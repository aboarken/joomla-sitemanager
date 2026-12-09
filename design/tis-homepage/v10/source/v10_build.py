# Design E "Playful": white canvas, pastel cards, round figures, native Tab addon for the journey.
W = '/tmp/claude-0/s/203032586177/scratchpad/work/'
exec(open(W + 'v9_build.py').read().split("\nif __name__ == '__main__':")[0])
if __name__ == '__main__':
    S.append(section('e-intro', '12', [col('e-in-c', W12, [text('e-in-k', '<p>Who We Are</p>', 'tis-k'),
        heading('e-in-h', 'A community of <span>leaders</span> and <span>learners</span>', 'h2', 'tis-h te-big'),
        text('e-in-t', f'<p class="tis-lead">{LEAD}</p><p>{ABOUT2}</p>', 'tis-t te-lead'), buttons('e-in-b', BTN_ABOUT)], 'col-md-12', 'tx-center')],
        'tis-r-e-intro', pad=P(110, 70), label='E · Welcome'))
    S.append(section('e-orbit', '12', [col('e-or-c', W12, [interact(photo('e-or-i', 'slide-26.jpg', 'te-wide', a=False), [(0, {'move': 54, 'opacity': 0.35}), (28, {'move': 0, 'opacity': 1}), (100, {'move': 0})])] +
        [counter(f'e-or-n{i}', n, sfx, lab, cls='te-bub', delay=120 * i) for i, (n, sfx, lab) in enumerate(FIGS)], 'col-md-12', 'te-orbit')],
        'tis-r-e-orbit', pad=P(0, 120), label='E · Photo and figures'))
    S.append(section('e-why', '5,7', [
        col('e-wh-a', W5, [text('e-wh-k', '<p>Why Choose T.I.S.?</p>', 'tis-k'), heading('e-wh-h', 'Students are our highest priority'), text('e-wh-t', f'<p>{WHY}</p>'),
            text('e-wh-m', MOTTO, 'te-motto'), buttons('e-wh-b', BTN_WHY)], 'col-md-5', 'tx-sticky'),
        col('e-wh-b2', W7, [feature(f'e-r{i}', t, '', icon=ic, body=b, cls='te-card', delay=90 * i) for i, (ic, t, b) in enumerate(REASONS)], 'col-md-7', 'te-cards')],
        'tis-r-e-why', bg='#f4f6f9', pad=P(110, 130), label='E · Why'))
    pane = lambda t, tag, f, alt, u, b, w_, h_: (f'<div class="te-pane"><div class="te-pane-img"><img src="/{HOME(f)}" alt="{alt}" width="{w_}" height="{h_}" loading="lazy"></div>'
        f'<div class="te-pane-t"><p class="te-pane-tag">{tag}</p><h3>{t}</h3><p>{b}</p><p><a class="te-pane-btn" href="{u}">Explore {t}</a></p></div></div>')
    S.append(section('e-jour', '12', [col('e-jo-c', W12, [text('e-jo-k', '<p>Our Educational Journey</p>', 'tis-k'), heading('e-jo-h', 'From first steps to graduation'),
        text('e-jo-p', f'<p>{JOUR}</p>', 'tis-intro'), tabs('e-jo-tabs', [(s[0], s[1], pane(*s)) for s in STAGES], 'te-tabs')], 'col-md-12', 'tx-center')],
        'tis-r-e-jour', pad=P(110, 110), label='E · Journey (Tab addon)'))
    S.append(section('e-prog', '12', [col('e-pr-c', W12, [text('e-pr-k', '<p>Academic Programmes</p>', 'tis-k'), heading('e-pr-h', 'International pathways, recognised qualifications'),
        text('e-pr-t', f'<p>{PROGT}</p>', 'tis-intro')] + [feature(f'e-p{i}', t, u, icon=ic, body=f'<p>{tag}</p>', cls='te-prog', delay=80 * i) for i, (t, tag, u, ic) in enumerate(PROGS)],
        'col-md-12', 'te-progs')], 'tis-r-e-prog', bg='#e6eef7', pad=P(100, 120), label='E · Programmes'))
    S.append(section('e-path', '12', [col('e-pa-c', W12, [text('e-pa-k', '<p>Admissions Information</p>', 'tis-k'), heading('e-pa-h', 'Your path to T.I.S.'),
        text('e-pa-p', f'<p>{PATH}</p>', 'tis-intro')], 'col-md-12', 'tis-head')], 'tis-r-e-path', pad=P(110, 52), label='E · Admissions heading'))
    S.append(section('e-steps', '12', [col('e-st-c', W12, [blocknumber(f'e-s{i}', f'{i + 1}', t, step_body(b, u, l), cls='te-step', delay=80 * i)
        for i, (t, b, u, l) in enumerate(STEPS)], 'col-md-12', 'te-steps')], 'tis-r-e-steps', pad=P(0, 56), label='E · Steps'))
    S.append(section('e-office', '5,7', [
        col('e-of-a', W5, [text('e-of-o', OFFICE_HEAD + OFFICE, 'te-office'), buttons('e-of-b', [('Register Now', URL['register'], 'primary', False)], 'tis-bg te-office-btn')], 'col-md-5', 'te-office-c'),
        col('e-of-t', W7, tiles('e-t'), 'col-md-7', 'tx-tiles te-tiles')], 'tis-r-e-office', pad=P(0, 110), label='E · Office and policies', center=True))
    S.append(news_section('tis-r-news tis-r-e-news', '#f4f6f9'))
    S.append(section('e-cta', '7,5', [
        col('e-ct-a', W7, [text('e-ct-k', '<p>Admissions</p>', 'tis-k'), heading('e-ct-h', 'Your child’s journey to excellence starts here'), text('e-ct-t', f'<p>{CTA}</p>'),
            buttons('e-ct-b', BTN_CTA), text('e-ct-c', CONTACT, 'tx-contact-w')], 'col-md-7', 'te-cta-a'),
        col('e-ct-p', W5, [interact(photo('e-ct-i', 'about-61.jpg', 'te-round', a=False, w=1500, h=2000), [(0, {'rotate': -10, 'opacity': 0.4}), (40, {'rotate': 0, 'opacity': 1}), (100, {'rotate': 0})])], 'col-md-5', 'te-cta-p')],
        'tis-r-e-cta', pad=P(110, 110), label='E · Call to action', center=True))
    S.append(accred('e-', 'tis-r-e-acc'))
    finish('/tmp/claude-0/s/203032586177/scratchpad/out/v10', ['v6.css', 'vx.css', 'v10.css'])
