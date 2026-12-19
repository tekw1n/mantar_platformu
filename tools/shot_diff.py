# Dev only: python3 -I tools/shot_diff.py runA runB id... — prints whether every angle of a taxon is pixel-identical.
import glob, os, sys
from PIL import Image, ImageChops
shots = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'shots')
a, b = sys.argv[1:3]
for tid in sys.argv[3:]:
    changed = []
    files = sorted(glob.glob(f'{shots}/{a}-{tid}-*.png'))
    for f in files:
        x = Image.open(f).convert('RGB')
        y = Image.open(f'{shots}/{b}-{tid}-' + f.rsplit('-', 1)[1]).convert('RGB')
        if x.size != y.size or ImageChops.difference(x, y).getbbox() is not None:
            changed.append(f.rsplit('-', 1)[1][:-4])
    print(tid, 'identical' if files and not changed else f'CHANGED {changed}' if files else 'NO FILES')
