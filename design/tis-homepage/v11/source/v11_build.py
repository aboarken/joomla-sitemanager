# Design F "Grid": white canvas, hairlines, numbered section rail on the left, photos with one large rounded corner.
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
exec(open(W + 'v9_build.py').read().split("\nif __name__ == '__main__':")[0])
def rail(key, no, label):
    return col(key, W3r, [text(key + '-t', f'<p class="tf-no" aria-hidden="true">{no}</p><p class="tf-label">{label}</p>', 'tf-rail-t', a=False)], 'col-md-3', 'tf-rail tx-sticky')
if __name__ == '__main__':
    S.append(section('f-intro', '3,9', [rail('f-in-r', '01', 'Who We Are'),
        col('f-in-c', W9, [heading('f-in-h', 'A community of leaders and learners', 'h2', 'tis-h tf-big'),
            text('f-in-t', f'<p class="tis-lead">{LEAD}</p><p>{ABOUT2}</p>', 'tis-t tf-cols'), buttons('f-in-b', BTN_ABOUT),
            interact(photo('f-in-i', 'slide-22.jpg', 'tf-wide', a=False), [(0, {'move': 54, 'opacity': 0.35}), (28, {'move': 0, 'opacity': 1}), (100, {'move': 0})])] + [counter(f'f-in-n{i}', n, sfx, lab, cls='tf-num', delay=90 * i) for i, (n, sfx, lab) in enumerate(FIGS)],
            'col-md-9', 'tf-intro-c')], 'tis-r-f-intro', pad=P(110, 100), label='F · 01 Who we are'))
    S.append(section('f-why', '3,9', [rail('f-wh-r', '02', 'Why Choose T.I.S.?'),
        col('f-wh-c', W9, [heading('f-wh-h', 'Students are our highest priority'), text('f-wh-t', f'<p>{WHY}</p>', 'tis-t tf-intro')] +
            [feature(f'f-r{i}', t, '', icon=ic, body=b, cls='tf-cell', delay=70 * i) for i, (ic, t, b) in enumerate(REASONS)] +
            [text('f-wh-m', MOTTO, 'tf-motto'), buttons('f-wh-b', BTN_WHY)], 'col-md-9', 'tf-why-c')], 'tis-r-f-why', pad=P(100, 100), label='F · 02 Why'))
    S.append(section('f-jour', '3,9', [rail('f-jo-r', '03', 'Our Educational Journey'),
        col('f-jo-c', W9, [heading('f-jo-h', 'From first steps to graduation'), text('f-jo-p', f'<p>{JOUR}</p>', 'tis-t tf-intro')] +
            [feature(f'f-j{i}', t, u, img=HOME(f), alt=alt, body=f'<span class="tf-tag">{tag}</span><p>{b}</p>', cls='tf-stage', btn=f'Explore {t}', delay=70 * i)
             for i, (t, tag, f, alt, u, b, w_, h_) in enumerate(STAGES)], 'col-md-9', 'tf-jour-c')], 'tis-r-f-jour', pad=P(100, 100), label='F · 03 Journey'))
    S.append(section('f-prog', '3,9', [rail('f-pr-r', '04', 'Academic Programmes'),
        col('f-pr-c', W9, [heading('f-pr-h', 'International pathways, recognised qualifications'), text('f-pr-t', f'<p>{PROGT}</p>', 'tis-t tf-intro')] +
            [feature(f'f-p{i}', t, u, icon=ic, body=f'<p>{tag}</p>', cls='tf-row', pos='left', delay=50 * i) for i, (t, tag, u, ic) in enumerate(PROGS)],
            'col-md-9', 'tf-prog-c')], 'tis-r-f-prog', pad=P(100, 100), label='F · 04 Programmes'))
    S.append(section('f-path', '3,9', [rail('f-pa-r', '05', 'Admissions Information'),
        col('f-pa-c', W9, [heading('f-pa-h', 'Your path to T.I.S.'), text('f-pa-p', f'<p>{PATH}</p>', 'tis-t tf-intro')] +
            [blocknumber(f'f-s{i}', f'0{i + 1}', t, step_body(b, u, l), cls='tf-step', delay=50 * i) for i, (t, b, u, l) in enumerate(STEPS)] +
            [text('f-pa-o', OFFICE_HEAD + OFFICE + f'<p><a class="tx-more" href="{URL["register"]}">Register Now</a></p>', 'tf-office')] + tiles('f-t'),
            'col-md-9', 'tf-path-c')], 'tis-r-f-path', pad=P(100, 100), label='F · 05 Admissions'))
    S.append(news_section('tis-r-news tis-r-f-news', None))
    S.append(section('f-cta', '12', [col('f-ct-c', W12, [interact(photo('f-ct-i', 'slide-5.jpg', 'tf-banner', a=False), [(0, {'move': 54, 'opacity': 0.35}), (28, {'move': 0, 'opacity': 1}), (100, {'move': 0})]),
        text('f-ct-k', '<p>Admissions</p>', 'tis-k'), heading('f-ct-h', 'Your child’s journey to excellence starts here'), text('f-ct-t', f'<p>{CTA}</p>'),
        buttons('f-ct-b', BTN_CTA), text('f-ct-cn', CONTACT, 'tx-contact-w')], 'col-md-12', 'tf-cta-c')], 'tis-r-f-cta', pad=P(90, 110), label='F · Call to action'))
    S.append(accred('f-', 'tis-r-f-acc', btn=True))
    finish('/tmp/claude-0/s/203032586177/scratchpad/out/v11', ['v6.css', 'vx.css', 'v11.css'])
