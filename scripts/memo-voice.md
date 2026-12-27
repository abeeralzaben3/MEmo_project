# Memo voice chat on Windows

The Laravel server connects only to the local Ollama chat endpoint at 127.0.0.1:11434. Install Ollama for Windows, start it, then run the following in PowerShell on the Laravel host.

```powershell
ollama pull qwen3:4b-instruct
$voice = Join-Path $env:USERPROFILE 'MemoVoice'
py -3.12 -m venv $voice
& "$voice/Scripts/python.exe" -m pip install piper-tts==1.9.2
Push-Location $voice
& "$voice/Scripts/python.exe" -m piper_tts.download_voices ar_JO-kareem-medium
Pop-Location
```

Set MEMO_OLLAMA_MODEL=qwen3:4b-instruct and MEMO_VOICE_DIR to the absolute directory containing Scripts/python.exe and both ar_JO-kareem-medium.onnx files in .env. Use forward slashes. The PHP account needs read and execute access. Run php artisan config:clear if configuration was cached.

Tap Memo once. After the greeting, spoken responses and on-page guidance, recognition resumes after 350 ms. Tap again or say وقف to stop. Silence, a hidden page, navigation or a permission error ends the conversation. Green means the browser has started recognition. Browser speech recognition requires microphone permission on localhost or HTTPS and may use a remote recognition service. The server receives text and up to three previous turns from this page. It sends no profile fields to Ollama. Piper generates WAV in memory. If unavailable, the browser attempts Arabic speech synthesis. The live room does not start recognition.

To check the feature, run php artisan test --filter=Memo and ask Memo two related questions on the same page. Verify that tapping while waiting cancels playback and that navigation commands still work when Ollama is offline.

For the greeting's timbre, put tone_converter.onnx and tone_encoder.onnx plus their LICENSE from https://huggingface.co/Miyauel/openvoice-v2-onnx/tree/c09fab220395c805cd5f4c785e2716a0d7243995 under MEMO_VOICE_DIR/openvoice. Use the pinned revision and verify the SHA256 values against the model repository. The voice converter reads only public/media/memo/0.wav as its target. It never uses microphone audio as the voice reference. Missing or failed conversion falls back to the original Piper voice.

On Windows, scripts/memo_speech.py starts a local named-pipe worker during generation. It reuses the Piper voice, OpenVoice sessions and greeting embedding for up to 15 minutes of inactivity, without a network port or a cache of children's messages. The worker requires the Laravel application key for pipe authentication. Direct synthesis remains available if the worker cannot start. After changing model files, let the worker expire before testing the new voice.
