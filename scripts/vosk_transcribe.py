#!/usr/bin/env python3
"""
سكريبت جسر Vosk - يُستدعى من PHP
الاستخدام: python3 vosk_transcribe.py --audio audio.wav --model models/vosk-model-ar
"""
import sys
import json
import wave
import argparse

def transcribe(audio_path: str, model_path: str) -> str:
    try:
        from vosk import Model, KaldiRecognizer
    except ImportError:
        print("", end="")
        return ""

    from pathlib import Path
    if not Path(model_path).exists():
        print("", end="")
        return ""

    model = Model(model_path)
    results = []

    try:
        with wave.open(audio_path, "rb") as wf:
            rec = KaldiRecognizer(model, wf.getframerate())
            rec.SetWords(False)
            while True:
                data = wf.readframes(4000)
                if not data:
                    break
                if rec.AcceptWaveform(data):
                    r = json.loads(rec.Result())
                    if r.get("text"):
                        results.append(r["text"])
            final = json.loads(rec.FinalResult())
            if final.get("text"):
                results.append(final["text"])
    except Exception:
        return ""

    return " ".join(results).strip()

if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--audio", required=True)
    parser.add_argument("--model", required=True)
    args = parser.parse_args()

    result = transcribe(args.audio, args.model)
    print(result, end="")
