import cv2, numpy as np
from PIL import Image, ImageFilter
U = '/tmp/claude-0/s/203032586177/scratchpad/up/'
src = cv2.imread(U + 'transportation.jpg')
H, W = src.shape[:2]

sr = cv2.dnn_superres.DnnSuperResImpl_create()
sr.readModel(U + 'models/EDSR_x4.pb'); sr.setModel('edsr', 4)
edsr = sr.upsample(src).astype(np.float32)                                  # no denoise: keeps the photo's own texture
lan = cv2.resize(src, (W * 4, H * 4), interpolation=cv2.INTER_LANCZOS4).astype(np.float32)

def grain(img, amount, seed=7):
    rng = np.random.default_rng(seed)
    g = rng.normal(0, amount, img.shape[:2]).astype(np.float32)
    g = cv2.GaussianBlur(g, (0, 0), 0.7)                                     # soft, film-like grain, same on all channels
    return np.clip(img + g[..., None], 0, 255)

def finish(img, size, name, sharpen=0):
    out = cv2.resize(img, size, interpolation=cv2.INTER_AREA)
    pil = Image.fromarray(cv2.cvtColor(out.astype(np.uint8), cv2.COLOR_BGR2RGB))
    if sharpen: pil = pil.filter(ImageFilter.UnsharpMask(radius=1.0, percent=sharpen, threshold=3))
    pil.save(U + name, quality=90, optimize=True, progressive=True)
    return pil

S3 = (W * 3, H * 3)   # 984 x 738: sharp enough for the 630px frame on high-density screens, less made-up detail than 4x
finish(grain(0.55 * edsr + 0.45 * lan, 3.2), S3, 'v_blend.jpg', 35)
finish(grain(edsr, 3.0), S3, 'v_edsr.jpg', 25)
finish(grain(lan, 3.0), S3, 'v_lanczos.jpg', 70)
print('ok')
