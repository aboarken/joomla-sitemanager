import cv2
from PIL import Image, ImageFilter, ImageEnhance
U = '/tmp/claude-0/s/203032586177/scratchpad/up/'
img = cv2.imread(U + 'transportation.jpg')
# light JPEG-artefact clean-up before upscaling
img = cv2.fastNlMeansDenoisingColored(img, None, 3, 3, 7, 21)
sr = cv2.dnn_superres.DnnSuperResImpl_create()
sr.readModel(U + 'models/EDSR_x4.pb')
sr.setModel('edsr', 4)
out = sr.upsample(img)                      # 1312 x 984
cv2.imwrite(U + 'edsr.png', out)
im = Image.open(U + 'edsr.png').convert('RGB')
im = im.filter(ImageFilter.UnsharpMask(radius=1.6, percent=60, threshold=2))
im = ImageEnhance.Contrast(im).enhance(1.04)
im = ImageEnhance.Color(im).enhance(1.05)
im.save(U + 'school-buses.jpg', quality=88, optimize=True, progressive=True)
# a plain enlargement for comparison
Image.open(U + 'transportation.jpg').resize(im.size, Image.BICUBIC).save(U + 'bicubic.jpg', quality=88)
print(im.size)
