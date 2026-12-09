set -e; cd /tmp/claude-0/s/203032586177/scratchpad
rm -rf out/v4/art/img; ART=1 python3 -I work/v4_render.py >/dev/null
python3 -I work/to_artifact.py out/v4/art/raw.html out/v4/art/index.html "version 4"
python3 -I -c "
p='out/v4/art/index.html';h=open(p,encoding='utf-8').read()
h=h.replace('https://admin.tis.edu.sa/files/other/2024-2025/showreel-web-light.mp4','showreel.mp4');open(p,'w',encoding='utf-8').write(h)"
rm out/v4/art/raw.html; ls out/v4/art/img | wc -l; du -sh out/v4/art
