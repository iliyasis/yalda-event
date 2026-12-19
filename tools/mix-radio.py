"""Prepare short backwards PCM clips from mono 22.05 kHz number recordings."""
import array
import math
import wave
from pathlib import Path

root = Path(__file__).resolve().parents[1] / 'resources' / 'radio'
for digit, note in enumerate([262, 294, 311, 392, 349, 311, 294, 262, 196], 1):
    with wave.open(str(root / f'{digit}.wav')) as src:
        assert src.getparams()[:3] == (1, 2, 22050)
        voice = array.array('h', src.readframes(src.getnframes()))
    active = [i for i, v in enumerate(voice) if abs(v) > 80]
    samples = array.array('h', [0]*3307)
    samples.extend(voice[max(0, active[0]-900):active[-1]+1000])
    samples.extend([0]*max(5000, 24700-len(samples)))
    peak = max(map(abs, samples))
    for i, sample in enumerate(samples):
        t = i / 22050
        env = math.exp(-3.6*t) * min(1, (len(samples)-i)/600)
        bell = math.sin(math.tau*note*t) + .4*math.sin(math.tau*note*2*t)
        samples[i] = round(sample*22000/peak + 1700*env*bell)
    samples.reverse()
    (root / f'{digit}.pcm').write_bytes(samples.tobytes())
