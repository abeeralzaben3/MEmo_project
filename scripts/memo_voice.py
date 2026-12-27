"""Synthesize text locally and match the voice of Memo's fixed greeting."""
from functools import lru_cache
import io
import json
import sys
import wave
from pathlib import Path

import numpy as np
import onnxruntime as ort
from piper_tts import PiperVoice, SynthesisConfig
from piper_tts.config import PiperConfig
from piper_tts.tashkeel import TashkeelDiacritizer, TASHKEEL_DIR

ROOT = Path(sys.prefix)
MODELS = ROOT / "openvoice"
GREETING = Path(__file__).resolve().parents[1] / "public/media/memo/0.wav"
RATE = 22050


def samples(wav):
    with wave.open(wav, "rb") as stream:
        if stream.getnchannels() != 1 or stream.getsampwidth() != 2:
            raise ValueError("Expected mono PCM16")
        data = np.frombuffer(stream.readframes(stream.getnframes()), "<i2").astype(np.float32) / 32768
        rate = stream.getframerate()
    if rate != RATE:
        data = np.interp(np.arange(0, len(data), rate / RATE), np.arange(len(data)), data)
    return data


def spectrum(data):
    # OpenVoice V2 uses a periodic Hann window and uncentered frames.
    frames = np.lib.stride_tricks.sliding_window_view(np.pad(data, 384, mode="reflect"), 1024)[::256]
    bins = np.fft.rfft(frames * np.hanning(1025)[:-1])
    return np.sqrt(np.abs(bins) ** 2 + 1e-6).astype(np.float32)[None, :, :]


def cpu_session(path, threads=6):
    # Piper, diacritization and conversion run in sequence. Idle pools must not
    # spin on the same CPU cores while the next model is running.
    settings = ort.SessionOptions()
    settings.intra_op_num_threads = threads
    settings.add_session_config_entry("session.intra_op.allow_spinning", "0")
    return ort.InferenceSession(str(path), settings, providers=["CPUExecutionProvider"])


@lru_cache(maxsize=1)
def tone_models():
    encoder = cpu_session(MODELS / "tone_encoder.onnx")
    converter = cpu_session(MODELS / "tone_converter.onnx")
    target = encoder.run(None, {"spec_t": spectrum(samples(str(GREETING)))})[0]
    return encoder, converter, target


def match_greeting(data):
    encoder, converter, target = tone_models()
    spec = spectrum(data)
    source = encoder.run(None, {"spec_t": spec})[0]
    result = converter.run(None, {
        "spec": spec.transpose(0, 2, 1),
        "lengths": np.array([spec.shape[1]], dtype=np.int64),
        "source": source.reshape(1, 256, 1),
        "target": target.reshape(1, 256, 1),
        "tau": np.array([0.25], dtype=np.float32),
    })[0].ravel()
    peak = np.max(np.abs(result))
    if not np.isfinite(peak) or peak < 0.001:
        raise ValueError("Voice conversion produced no speech")
    out = io.BytesIO()
    with wave.open(out, "wb") as wav:
        wav.setparams((1, 2, RATE, 0, "NONE", ""))
        wav.writeframes((result * (28000 / peak)).astype("<i2").tobytes())
    return out.getvalue()


@lru_cache(maxsize=1)
def speech_model():
    model = ROOT / "ar_JO-kareem-medium.onnx"
    try:
        config = PiperConfig.from_dict(json.loads(model.with_suffix(".onnx.json").read_text(encoding="utf-8")))
        voice = PiperVoice(session=cpu_session(model), config=config)
        diacritizer = TashkeelDiacritizer()
        diacritizer.session = cpu_session(TASHKEEL_DIR / "model.onnx", 1)
        voice.tashkeel_diacritizier = diacritizer
        return voice
    except (TypeError, AttributeError, ValueError):
        return PiperVoice.load(model)


def warm():
    speech_model()
    if MODELS.is_dir():
        try:
            tone_models()
        except Exception:
            pass  # Piper remains available without the optional converter.


def synthesize(text):
    voice = speech_model()
    audio = io.BytesIO()
    with wave.open(audio, "wb") as wav:
        voice.synthesize_wav(text, wav, syn_config=SynthesisConfig(length_scale=0.88))
    if MODELS.is_dir():
        try:
            audio.seek(0)
            return match_greeting(samples(audio))
        except Exception as error:
            print("OpenVoice unavailable:", type(error).__name__, file=sys.stderr)
    return audio.getvalue()


if __name__ == "__main__":
    sys.stdout.buffer.write(synthesize(sys.stdin.buffer.read(2048).decode("utf-8").strip()))
