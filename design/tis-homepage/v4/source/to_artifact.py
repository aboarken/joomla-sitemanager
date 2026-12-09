import re,base64,io,sys
from PIL import Image
src,dst,label=sys.argv[1:4]
h=open(src,encoding='utf-8').read()
def du(path):
    im=Image.open(path).convert('RGB');im.thumbnail((700,700));b=io.BytesIO();im.save(b,'JPEG',quality=74)
    return 'data:image/jpeg;base64,'+base64.b64encode(b.getvalue()).decode()
h=re.sub(r'https://www\.tis\.edu\.sa/images/multimedia/achievements/([\w.-]+)',lambda m:du('/tmp/claude-0/s/203032586177/scratchpad/site/images__multimedia__achievements__'+m.group(1)),h)
h=re.sub(r'<title>[^<]*</title>',f'<title>T.I.S. homepage preview, {label}</title><meta name="claude:search" content="Preview of a redesigned school homepage body ({label}): video hero, photo sections, programmes, news and admissions, laid out as the page would appear on the school website. Scroll to see the transparent header become frosted.">',h,count=1)
open(dst,'w',encoding='utf-8').write(h)
