# Dev only: python3 tools/shot_sheet.py out.png run1 [run2 ...] — rows: taxon x run, columns: reference photo + angles.
import os, sys
from PIL import Image, ImageDraw
SLUGS = {3: 'amanita-muscaria', 4: 'boletus-edulis', 5: 'cantharellus-cibarius', 11: 'morchella-esculenta',
         17: 'terfezia-boudieri', 10: 'pleurotus-ostreatus', 12: 'gyromitra-esculenta',
         1: 'amanita-caesarea', 2: 'amanita-phalloides', 6: 'omphalotus-olearius', 7: 'agaricus-campestris',
         8: 'agaricus-xanthodermus', 9: 'lactarius-deliciosus', 13: 'macrolepiota-procera', 14: 'lepiota-brunneoincarnata',
         15: 'armillaria-mellea', 16: 'galerina-marginata',
         18: 'agaricus-bisporus', 19: 'lentinula-edodes', 20: 'hericium-erinaceus', 21: 'cyclocybe-aegerita', 22: 'flammulina-filiformis'}
ANGLES = os.environ.get('ANGLES', 'front,quarter,side,bottom,close,under').split(',')
W, H = 320, 240
root = os.path.dirname(os.path.abspath(__file__))
out, runs = sys.argv[1], sys.argv[2:]
ids = [int(x) for x in os.environ.get('IDS', ','.join(map(str, SLUGS))).split(',')]
sheet = Image.new('RGB', (W * (len(ANGLES) + 1), H * len(ids) * len(runs)), 'white')
d = ImageDraw.Draw(sheet)

def fit(path, x, y):
    im = Image.open(path).convert('RGB')
    s = max(W / im.width, H / im.height)  # cover, centre crop: the stage is wider than a cell
    im = im.resize((round(im.width * s), round(im.height * s)))
    l, t = (im.width - W) // 2, (im.height - H) // 2
    sheet.paste(im.crop((l, t, l + W, t + H)), (x, y))

for r, tid in enumerate(ids):
    for k, run in enumerate(runs):
        y = (r * len(runs) + k) * H
        ref = f'{root}/../assets/img/taxa/{SLUGS[tid]}.jpg'
        if os.path.exists(ref):
            fit(ref, 0, y)
        for i, a in enumerate(ANGLES):
            p = f'{root}/shots/{run}-{tid}-{a}.png'
            if os.path.exists(p):
                fit(p, W * (i + 1), y)
        d.text((4, y + 4), f'{SLUGS[tid]} [{run}]', fill='black', stroke_width=3, stroke_fill='white')
sheet.save(out)
