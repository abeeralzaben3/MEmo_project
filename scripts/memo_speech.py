"""A per-installation Windows named pipe keeps the speech models warm between turns."""
import os
from pathlib import Path
from multiprocessing.connection import Client, Listener
import subprocess
import sys
import threading
import time

HERE = Path(__file__).resolve().parent
KEY = bytes.fromhex(os.environ["MEMO_PIPE_KEY"])
REVISION = max((HERE / name).stat().st_mtime_ns for name in ("memo_speech.py", "memo_voice.py"))
ADDRESS = r"\\.\pipe\memo-voice-" + KEY[:10].hex() + "-" + str(REVISION)


def connect():
    return Client(ADDRESS, family="AF_PIPE", authkey=KEY[10:])


def serve():
    # Exchange only bounded UTF-8 bytes and WAV bytes, never serialized objects.
    with Listener(ADDRESS, family="AF_PIPE", authkey=KEY[10:]) as server:
        sys.path.insert(0, str(HERE))
        from memo_voice import synthesize, warm
        warm()
        while True:
            idle = threading.Timer(900, os._exit, args=(0,))
            idle.daemon = True
            idle.start()
            try:
                with server.accept() as pipe:
                    idle.cancel()
                    text = pipe.recv_bytes(2048).decode("utf-8")
                    pipe.send_bytes(synthesize(text[:360]) if text else b"")
            except Exception:
                # A cancelled client must not take down the next turn.
                continue
            finally:
                idle.cancel()


def request(data):
    try:
        pipe = connect()
    except FileNotFoundError:
        subprocess.Popen(
            [sys.executable, "-I", __file__, "--serve"],
            stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
            creationflags=subprocess.CREATE_NO_WINDOW | subprocess.DETACHED_PROCESS,
            close_fds=True,
        )
        if not data:
            return b""
        for _ in range(60):
            time.sleep(0.05)
            try:
                pipe = connect()
                break
            except FileNotFoundError:
                continue
        else:
            raise TimeoutError("Voice worker did not start")
    with pipe:
        pipe.send_bytes(data)
        return pipe.recv_bytes(8_000_000)


if __name__ == "__main__":
    if "--serve" in sys.argv:
        serve()
    else:
        data = sys.stdin.buffer.read(2048)
        try:
            result = request(data)
        except (OSError, EOFError):
            result = b""
        if data and not result:
            sys.path.insert(0, str(HERE))
            from memo_voice import synthesize
            result = synthesize(data.decode("utf-8"))
        sys.stdout.buffer.write(result)
