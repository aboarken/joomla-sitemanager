"""Academics: every piece of content from the current Academics pages, kept and lightly edited (British English, typos fixed).
Sources: articles 220, 221, 222 (Curriculum), 186, 187, 188, 189, 190 (Exams), 191, 193 (Student), 194 (Homework Policy),
and the menu items Handbooks, Agendas & Notifications, Academic Calendars, Stories and Software."""

# ------------------------------------------------------------------ existing addresses (kept)
AL = dict(
    primary='/academics/curriculum/primary-kg1-5', lower='/academics/curriculum/lower-secondary-6-8', upper='/academics/curriculum/upper-secondary-stage-9-12',
    checkpoint='/academics/exams/british-program/cambridge-checkpoint', igcse='/academics/exams/british-program/igcses-a-levels',
    american='/academics/exams/american-program', map='/academics/exams/map', delf='/academics/exams/delf',
    activities='/academics/student/curricular-activities', council='/academics/student/student-council',
    homework='/academics/student/homework-policy', handbooks='/academics/student/handbooks',
    agendas='https://portal.tis.edu.sa/course/view.php?id=676', calendars='/academics/downloads/calendars',
    stories='https://portal.tis.edu.sa/course/view.php?id=675', software='https://portal.tis.edu.sa/course/view.php?id=677',
    collegeboard='https://www.collegeboard.org/', delfinfo='https://www.ciep.fr/en/delf-dalf',
    nwea_pd='https://destinationpd.nwea.org/_layouts/nwea/login/default.aspx?ReturnUrl=%2f_layouts%2fAuthenticate.aspx%3fSource%3d%252F&amp;Source=%2F',
    nwea_admin='https://teach.mapnwea.org/',
    nwea_practice='https://practice.mapnwea.org/?mkt_tok=eyJpIjoiWVRCaFlXRTVPRFV4TVRjdyIsInQiOiIrMEl5WXd4aVU5YjgwMW5ubTQ2QVF2SlVmZXNlRldOOTNIVEg2YWd1WEFleEZ3bStzaWN1NjBIYmNadDR0VG4xMmVuMytxcGlYZENWME81RU9nNVFGTndNVkkxbzBnSHRRdndnWEYzdHVCQmFxSUs1cHorOXVaR2ZtUlVUS3ZzSyJ9#/practice-landing',
    council_video='https://thamerinternationalschool.sharepoint.com/sites/MD/_layouts/15/stream.aspx?id=%2Fsites%2FMD%2FShared%20Documents%2FUpper%20Primary%20School%2F2025%2D2026%2Fstudents%20council%20%28UPS%29%2014%2D10%2D2025%2Fvideo%2FStudents%20Council%20Promo%2Emp4&amp;referrer=StreamWebApp%2EWeb&amp;referrerScenario=AddressBarCopied%2Eview%2E66b661c6%2D35a8%2D4547%2D98e2%2D1589eab08394',
    contact='/connect/contact/send-a-message', enquiry='/admissions/make-an-enquiry')

# ------------------------------------------------------------------ photos (none of them is used on the home page)
APH = {
    'robotics': ('images/about/about-46.jpg', 'Pupils building a robotics project together in the innovation lab'),
    'kg': ('images/about/about-60.jpg', 'Young pupils and their teacher at a play-based learning table'),
    'ictlab': ('images/about/about-43.jpg', 'Pupils working at computers in the ICT lab'),
    'science': ('images/about/about-51.jpg', 'Senior students in lab coats with their teacher in the science laboratory'),
    'library': ('images/about/about-41.jpg', 'Pupils reading and studying at tables in the school library'),
    'reading': ('images/about/about-42.jpg', 'Two girls reading books together in the library'),
    'vr': ('images/about/about-45.jpg', 'Pupils exploring virtual reality headsets in a classroom'),
    'complab': ('images/about/about-44.jpg', 'A bright computer lab with rows of computers and coloured chairs'),
    'team': ('images/about/about-47.jpg', 'A school football team in yellow kit on the outdoor pitch'),
    'gym': ('images/about/about-49.jpg', 'Girls in a fitness class in the school gymnasium'),
    'friends': ('images/about/about-53.jpg', 'Students chatting together on a bench in the shaded courtyard'),
    'kgline': ('images/about/about-52.jpg', 'Smiling young pupils in school uniform in a colourful corridor'),
    'act1': ('images/about/about-58.jpg', 'A smiling boy wearing a whale hat he made for the Hat Parade'),
    'act2': ('images/about/about-61.jpg', 'A girl in front of a "Crazy Hair" chalkboard on a school activity day'),
    'act3': ('images/about/about-60.jpg', 'Young pupils and their teacher during a hands-on classroom activity'),
    'astro': ('images/about/about-59.jpg', 'Young pupils dressed as astronauts in front of a space display'),
    'council': ('images/old/Academics/student-council.jpg', 'A student giving his election speech for the Student Council'),
}
LOGO = {
    'primary': ('images/old/Academics/Primary.png', 'T.I.S. Cambridge Primary Checkpoint', 343, 128),
    'secondary': ('images/old/Academics/Secondary.png', 'T.I.S. Cambridge Secondary Checkpoint', 343, 126),
    'igcse': ('images/old/Academics/IGCSE.png', 'Thamer International Schools IGCSE', 329, 115),
    'alevel': ('images/old/Academics/ASandA.png', 'Thamer International Schools A Levels', 329, 123),
    'sat': ('images/old/Academics/SAT.jpg', 'T.I.S. American Program', 500, 332),
    'delf': ('images/old/Academics/DELF.jpg', 'DELF and DALF', 303, 269),
    'cie': ('images/old/Academics/Cambridge-CIE.jpg', 'Cambridge International Examinations', 400, 84),
}

# ================================================================== CURRICULUM (articles 220, 221, 222)
CUR_INTRO = ('Thamer International Schools’ curriculum offers learners an inspiring educational journey, built on a carefully designed framework '
             'that blends academic rigour with engaging, age-appropriate learning experiences.')
TRAITS = [('fas fa-brain', 'Intelligent'), ('fas fa-bolt', 'Dynamic'), ('fas fa-book-open-reader', 'Well-educated reader'), ('fas fa-shield-heart', 'Courageous'),
          ('fas fa-lightbulb', 'Productive and innovative'), ('fas fa-mountain', 'Challenge taker'), ('fas fa-trophy', 'Achiever'), ('fas fa-hand-holding-heart', 'Generous'),
          ('fas fa-face-smile', 'Positive'), ('fas fa-gem', 'Refined')]
STAGES = [
    dict(k='primary', n='01', grades='KG1–5', t='Primary Stage', sub='Grades KG1–5', ph='kg', icon='fas fa-shapes', old=AL['primary'],
         lead='At every stage of primary education, students develop knowledge, skills and understanding through interactive, meaningful activities that nurture curiosity and a love of learning.',
         body=['<p>The Primary Curriculum at <strong>T.I.S.</strong> builds <strong>strong foundations across the core subjects</strong>: English, Mathematics, Science, ICT, Arabic, Islamic Studies and Social Studies, alongside <strong>enriching programmes in STEM, Art and Physical Education</strong>. This balanced approach supports students’ intellectual, creative, physical and social development.</p>',
               '<p>The curriculum is guided by clear, measurable objectives that integrate the <strong>American Common Core and General Science Standards with the British Cambridge Primary Standards</strong>. This carefully aligned model ensures that students in the Primary and Lower Secondary stages become <strong>well-rounded, confident learners</strong>, fully prepared to move smoothly into Secondary education without academic gaps.</p>',
               '<p>With a strong emphasis on language, numeracy and scientific inquiry, the T.I.S. Primary Curriculum empowers learners to <strong>communicate confidently, think critically and apply their knowledge</strong> across all core subjects. Progress is measured against internationally recognised benchmarks through the <strong>American MAP® assessments and Cambridge Primary Checkpoint</strong>, giving parents and teachers clear, reliable insight into achievement against global standards.</p>',
               '<p>At this stage, <strong>many essential soft skills begin to emerge</strong>, and the character of Thamer students becomes increasingly clear.</p>'],
         subjects=['English', 'Mathematics', 'Science', 'ICT', 'Arabic', 'Islamic Studies', 'Social Studies', 'STEM', 'Art', 'Physical Education'],
         assess=['American MAP® assessments', 'Cambridge Primary Checkpoint'],
         standards='American Common Core and General Science Standards, with the British Cambridge Primary Standards'),
    dict(k='lower-secondary', n='02', grades='6–8', t='Lower Secondary Stage', sub='Grades 6–8', ph='robotics', icon='fas fa-flask', old=AL['lower'],
         lead='Thamer International Schools prepares students in Grades 6–8 for a smooth and successful move to Senior School.',
         body=['<p>Our Lower Secondary curriculum <strong>combines the American Common Core and Next Generation Science Standards with the Cambridge Lower Secondary framework</strong>, giving teachers a flexible platform to develop students’ academic skills, critical thinking and confidence across all subjects.</p>',
               '<p>Progress is tracked through internationally recognised assessments, <strong>including the American MAP® tests and Cambridge Lower Secondary exams</strong>, giving parents clear insight into their child’s strengths, areas for growth and future learning pathways.</p>',
               '<p>At the end of Grade 8, <strong>Thamer International Schools hosts a full orientation for parents and students</strong>, outlining both the American and British Senior School pathways and university requirements worldwide. With expert guidance from our academic team, families can confidently choose the pathway that suits their child best: <strong>British (IGCSE, GCE A Level) or American (SAT, SAT II)</strong>.</p>',
               '<p>Throughout these years, the soft skills built in earlier stages continue to shape our students’ personalities.</p>'],
         assess=['American MAP® tests', 'Cambridge Lower Secondary exams'],
         standards='American Common Core and Next Generation Science Standards, with the Cambridge Lower Secondary framework'),
    dict(k='upper-secondary', n='03', grades='9–12', t='Upper Secondary Stage', sub='Senior School, Grades 9–12', ph='science', icon='fas fa-graduation-cap', old=AL['upper'],
         lead='At Thamer International Schools (T.I.S.), we inspire students to reach their full potential through two distinguished academic pathways, each designed around students’ goals and a successful future.',
         body=[], assess=['Cambridge IGCSE and GCE A Levels', 'SAT'], standards='The British or the American pathway'),
]
BRITISH = dict(
    t='British Programme', sub='Cambridge IGCSE and GCE A Levels', icon='fas fa-crown',
    p=['Our British Programme follows the prestigious <strong>Cambridge Upper Secondary Curriculum</strong>, preparing students for internationally recognised qualifications: <strong>Cambridge IGCSE (Grades 9–10) and GCE A Levels</strong> (Upper Secondary Stage).',
       'Students enjoy a broad and balanced education across a range of subjects, guided by learner-centred and enquiry-based approaches.'],
    subjects=['English as a First Language and Second Language', 'Arabic as a First Language', 'Mathematics', 'Science: Chemistry, Biology, Physics', 'Business Studies, Accounting, ICT'],
    close='Cambridge qualifications are recognised by top universities worldwide, so T.I.S. students know their education is valued both locally and internationally. This programme suits learners seeking rigorous academic preparation with a global perspective.')
AMERICAN = dict(
    t='American Programme', sub='Four years, 32 credits, Grades 9–12', icon='fas fa-flag-usa',
    p=['Our American Programme emphasises <strong>diversity, creativity and critical thinking</strong> through a four-year, <strong>32-credit curriculum (Grades 9–12)</strong>. This pathway nurtures well-rounded students with the knowledge, skills and character to thrive in a global community.'],
    goals=['Develop critical thinking and combine knowledge with essential skills', 'Promote communication and the collaborative expression of ideas',
           'Foster creativity, perseverance and technological skill', 'Strengthen teamwork and social skills', 'Build character, self-esteem and global awareness',
           'Encourage respect and appreciation for diverse cultures', 'Instil confidence and resilience', 'Show that education is a joyful journey and a lifelong investment'],
    close='The American Programme covers Mathematics, Biology, Chemistry, Physics, World History, Psychology, English and more, so students graduate as confident, adaptable and capable learners, ready to succeed in higher education and beyond. Our students proudly carry Thamer’s values and soft skills wherever they go, ready to make their mark on the world.')

# ================================================================== EXAMINATIONS (articles 186, 187, 188, 189, 190)
EX_INTRO = 'International exams and assessments that measure progress and open doors to universities worldwide, from the early grades to graduation.'
EXAMS = [
    dict(k='cambridge-checkpoint', t='Cambridge Checkpoint', prog='British Programme', icon='fas fa-flag-checkered', logo=['primary', 'secondary'], old=AL['checkpoint'],
         who='Primary: Grade 6 · Secondary: Grade 8', when='One series a year, April/May', by='Marked by Cambridge',
         short='Checkpoint tests in English, Mathematics and Science give an international benchmark at the end of Primary and Lower Secondary.',
         parts=[('A. Cambridge Primary Checkpoint', 'primary',
                 ['Cambridge Primary Checkpoint is designed to <strong>help students learn</strong> by giving <strong>detailed feedback</strong> on their strengths and weaknesses in the key curriculum <strong>areas: English, Mathematics and Science</strong>.',
                  'The tests are only available to schools that offer Cambridge Primary, and <strong>Thamer International Schools is authorised to conduct Cambridge Primary Examinations</strong>. They are usually taken at the end of the <strong>final year of the programme</strong>. They are marked by Cambridge and give <strong>T.I.S.</strong> an <strong>international benchmark for learner performance</strong>. Each student receives a statement of achievement and a diagnostic feedback report, giving T.I.S. invaluable information and parents extra confidence in the feedback they receive. <strong>T.I.S. holds one Cambridge Primary Checkpoint series each year, in April/May.</strong>',
                  '<strong>Students start preparing for Primary Checkpoint in Grade 4 and sit the examinations at the end of Grade 6.</strong>']),
                ('B. Cambridge Secondary Checkpoint', 'secondary',
                 ['These tests assess learners at the end of <strong>Cambridge Secondary 1</strong>, and <strong>Thamer International Schools is authorised to conduct Cambridge Secondary 1 Checkpoint Exams</strong>. They are available in <strong>English, Mathematics and Science</strong>, and give valuable feedback on students’ strengths and weaknesses before they <strong>move on to the next stage of education</strong>.',
                  'The tests are marked by <strong>Cambridge</strong> and give Thamer International Schools an external international benchmark for learner performance. Each student receives a statement of achievement and a <strong>diagnostic feedback report</strong>, giving T.I.S. detailed information and parents extra confidence in the feedback they receive.',
                  '<strong>T.I.S.</strong> holds one <strong>Cambridge Secondary 1 Checkpoint series</strong> each year, in <strong>April/May</strong>. The tests cover all major areas of learning in the <strong>Cambridge Secondary 1 curriculum frameworks</strong> for English, Mathematics and Science.',
                  'Students start preparing for <strong>Cambridge Secondary Checkpoint</strong> in Grade 7 and sit the <strong>examinations at the end of Grade 8</strong>.'])]),
    dict(k='igcse-and-a-levels', t='IGCSEs and A Levels', prog='British Programme', icon='fas fa-award', logo=['igcse', 'alevel'], old=AL['igcse'],
         who='Grades 9–12', when='Twice a year: May/June and October/November', by='Results in August and January',
         short='Internationally respected qualifications, widely accepted for university entrance, taken in Grades 9 to 12.',
         intro='<strong>IGCSE and the GCE Advanced Level</strong> have international credibility as <strong>educational qualifications and are widely accepted</strong> as prestigious university entrance qualifications. <strong>T.I.S. offers these programmes</strong>, whose examinations are conducted by the <strong>Cambridge Local Examination Syndicate in the United Kingdom</strong>. The courses are taken by students in Grades 9, 10, 11 and 12.',
         parts=[('A. Cambridge IGCSE', 'igcse',
                 ['<strong>Thamer International Schools is authorised to conduct Cambridge IGCSE</strong> and holds <strong>Cambridge IGCSE examination sessions</strong> twice a year, in May/June and October/November.',
                  '<strong>Students</strong> prepare for the <strong>official IGCSE exams</strong> from <strong>Grade 9</strong>, and assessment takes place at the end of the course, at the end of <strong>Grade 10</strong>.',
                  'In <strong>Grade 9</strong>, students take <strong>the following subjects</strong>: English as a Second Language, Mathematics, Chemistry, Biology, Physics, Information Technology, Business Studies, Accounting, Arabic and Islamic Studies.',
                  'In <strong>Grade 10</strong>, students may choose six to nine of these subjects for the <strong>May/June or October/November examinations</strong>, with results published in August and January.',
                  'The <strong>school offers</strong> only the extended curricula, making <strong>Cambridge IGCSE</strong> suitable for a wide range of abilities.',
                  '<strong>At T.I.S.</strong>, English is taught as a Second Language. <strong>This broadens the opportunities</strong> for students to show their learning, particularly when their <strong>first language is not English</strong>. Grades are benchmarked using eight internationally recognised grades, <strong>A* to G, with clear guidelines</strong> explaining the standard of achievement for each grade.']),
                ('B. Cambridge International AS and A Level', 'alevel',
                 ['<strong>Thamer International Schools is authorised to conduct Cambridge International AS and A Level Exams</strong> and holds the examination series twice a year, in May/June and October/November. Results are issued in August and January.',
                  '<strong>Cambridge International A Level</strong> is typically a two-year course, and <strong>Cambridge International AS Level</strong> is typically a one-year course.',
                  'Up to six subjects can be taken in <strong>Grade 11 at AS Level</strong>, and the chosen subjects continue in <strong>Grade 12 for A2</strong> to complete the <strong>GCE Advanced Level</strong> requirements. The minimum number of <strong>A Level</strong> subjects for a student in any country is two.',
                  'The <strong>schools offer</strong> the following subjects at <strong>GCE Advanced Level (AS)</strong> of the University of Cambridge Local Examination Syndicate: Mathematics, Biology, Chemistry, Physics, Information Technology and Business Studies.',
                  'Students should aim for at least a <strong>C grade in their IGCSEs</strong>. Grades below C do not give them the <strong>opportunity to enrol for AS</strong>, so students are advised to retake the subjects they need in the <strong>October/November session</strong>.'])],
         options=('Students can choose from a range of assessment options to gain Cambridge International AS and A Level qualifications:',
                  ['Take the <strong>Cambridge International AS Level only</strong>. The syllabus content is half a <strong>Cambridge International A Level</strong>.',
                   'Take a <strong>“staged” assessment route</strong>: take the Cambridge International AS Level in one examination series and complete the final <strong>Cambridge International A Level</strong> in a later series.',
                   'Take all papers of the <strong>Cambridge International A Level</strong> course in the same examination session, usually at the end of the course, <strong>at the end of Grade 12</strong>.'])),
    dict(k='sat', t='SAT', prog='American Programme', icon='fas fa-pencil', logo=['sat'], old=AL['american'],
         who='Grades 9–12', when='Several dates a year', by='Certified SAT test centre since May 2017',
         short='The American Diploma Program prepares students for the SAT 1 and SAT 2, and T.I.S. is a certified SAT test centre.',
         intro='<strong>Thamer International Schools</strong> offers its students in Grades 9 to 12 the <strong>American Diploma Program</strong>. Our students are prepared to sit the <strong>SAT 1 and SAT 2 examinations</strong>. Thamer International Schools is proud to have been an officially <strong>certified SAT test centre since May 2017</strong>.'),
    dict(k='map', t='MAP Growth', prog='Assessment', icon='fas fa-chart-line', logo=[], old=AL['map'],
         who='Grades K–8', when='Three times a year', by='NWEA, computer adaptive',
         short='Computer-adaptive tests three times a year show each student’s growth and learning needs, so teaching can be tailored to them.',
         p=['<strong>Northwest Evaluation Association (NWEA)</strong> is a global non-profit educational services organisation known for its assessment, <strong>Measures of Academic Progress (MAP)</strong>. These assessments measure students’ growth and learning needs, help teachers accelerate learning, and are based on research that supports assessment validity and data interpretation.',
            'At <strong>Thamer International Schools</strong>, as in any classroom, students learn and grow at different rates. To help tailor teaching to the needs of every student, this computer-adaptive, research-based assessment is given <strong>three times during the school year in Grades K–8</strong>. NWEA assessments give precise and immediate results that identify learning levels, and the <strong>data is used to differentiate instruction</strong>.'],
         quote='NWEA assessments react to each student’s answers. In the testing world, <strong>this makes assessments “adaptive”</strong>, or personalised to measure the needs of every student. If your child answers a question correctly, the test follows up with a more challenging question. <strong>If your child answers incorrectly, the test follows up with an easier question.</strong>',
         p2='This <strong>computer-adaptive test adjusts</strong> to each student’s instructional level for personalised testing. It gives a clear <strong>picture of students’ performance across a range of subjects without being limited to a particular grade level</strong>, making it easy to build individual learning plans. NWEA assessments can also be used as a diagnostic tool to help with student placement, and to measure gains <strong>that give insight into programme effectiveness</strong>.',
         links=[('NWEA Destination PD', 'For teachers, coordinators, heads and administrators', 'nwea_pd', 'fas fa-chalkboard-user'),
                ('NWEA MAP Administration', 'For teachers, coordinators, heads and administrators', 'nwea_admin', 'fas fa-laptop'),
                ('NWEA MAP Practice Tests', 'For students · Username: grow · Password: grow', 'nwea_practice', 'fas fa-pen-to-square')]),
    dict(k='delf', t='DELF', prog='French', icon='fas fa-language', logo=['delf'], old=AL['delf'],
         who='Candidates for French diplomas', when='Official external examination', by='French Ministry of Education',
         short='Official French diplomas, with preparation workshops at school. T.I.S. was the first school in Jeddah chosen by the French Embassy to host them.',
         p=['<strong>T.I.S.</strong> prepares its students to sit the <strong>official French external examination</strong>. Students from various schools were <strong>hosted by T.I.S.</strong> to sit the DELF exams this year. It was the first time a school in Jeddah was chosen to do so by the French Embassy.',
            'The <a href="{delfinfo}"><strong>DELF (Diploma in French Language Studies)</strong></a> and the <a href="{delfinfo}"><strong>DALF (Diploma in Advanced French Language Studies)</strong></a> are official diplomas issued by the French Ministry of Education to certify the French skills of foreign students and of French people who come from a <strong>non-French-speaking country</strong>.',
            'The <a href="{delfinfo}"><strong>DELF and DALF</strong></a> comprise six independent diplomas, so candidates can <strong>register directly for the examination of their choice</strong>. Preparation workshops are available at our school. Each level assesses four skills: oral comprehension, spoken French, written comprehension and written French. The minimum mark to be awarded the diploma is <strong>50/100 points (the eliminatory mark is below 5/25)</strong>.',
            '<strong>DELF A1 recognises basic knowledge.</strong> It is the most basic level of language use, called the <strong>“discovery” stage</strong>. At this stage, learners can interact in a simple way: they can speak about themselves and their immediate environment. <strong>The language spoken is French (Français).</strong>']),
]
SAT_CODE = dict(code='692175', lines=['692175', 'THAMER INTERNATIONAL SCHOOLS', 'PO BOX 52799', 'JEDDAH, SAUDI ARABIA 21573'])
SAT_REG = ['Students may register for the <strong>SAT on the <a href="{collegeboard}" target="_blank" rel="noopener">College Board website</a> (only)</strong>. College Board <strong>school code 692175</strong> has been assigned to <strong>Thamer International Schools</strong>.',
           'The name, address and code number assigned to our school are entered in the <strong>National Secondary School List</strong> as shown.',
           'The <strong>code assigned</strong> to our school allows us to receive our <strong>students’ SAT scores and SAT publications</strong>.',
           'Students are advised to use this <strong>number when registering for SAT assessments</strong>. If the correct code number is not used, <strong>copies of the student’s score report</strong> will not be sent to them.']
SAT_DATES = ('The test dates for the <strong>Academic Year 2019–2020</strong> are as follows:',
             [('24 August 2019', '26 July 2019'), ('5 October 2019', '6 September 2019'), ('2 November 2019', '3 October 2019'), ('7 December 2019', '8 November 2019'),
              ('14 March 2020', '14 February 2020'), ('2 May 2020', '3 April 2020'), ('6 June 2020', '8 May 2020')])

# ================================================================== STUDENT LIFE (articles 191, 193)
SL_INTRO = 'Activities, clubs, trips and a Student Council that gives every student a voice: learning at T.I.S. goes well beyond the classroom.'
CO_INTRO = ('Our <strong>school’s academic programmes</strong> offer a wide variety of co-curricular activities to supplement formal learning. <strong>Students are strongly encouraged</strong> to take part in a <strong>co-curricular programme</strong>. '
            'Its variety ensures there is <strong>something for the interests and abilities of every student</strong>. Our students are <strong>challenged to use their free time</strong> in a constructive and fulfilling way, within the school’s general goals. These include:')
CO_GOALS = ['The development of new skills that reflect the <strong>interests of individual students</strong>.',
            'Personal and <strong>social development through experiences</strong> that build qualities such as cooperation, tolerance, self-confidence and respect for others, <strong>as well as for the environment</strong>.',
            'An appreciation of <strong>diversity and multiculturalism</strong>.']
ACTS = [('fas fa-futbol', 'Sports Days', 'Activities include football, running, volleyball and badminton.'),
        ('fas fa-earth-americas', 'International Day', 'A day to recognise and celebrate people and cultures from all around the world.'),
        ('fas fa-seedling', 'Earth Day', 'Dedicated to tree planting, awareness and conserving resources, through posters and presentations made by students.'),
        ('fas fa-spell-check', 'Spelling Bee', 'Students compete to find the best speller in their class. The English department of each section sets the word lists.'),
        ('fas fa-square-root-variable', 'Maths Competition', 'Students compete to find the best “mathematician” in their class. The Maths department of each section sets the material.'),
        ('fas fa-microscope', 'Science Fair', 'Students prepare scientific projects linked to the units of inquiry studied during the year. The Science department of each section sets the requirements.'),
        ('fas fa-pen-nib', 'Arabic Competition', 'Students compete in handwriting, grammar or poetry contests. The Arabic department of each section sets the requirements.'),
        ('fas fa-hat-wizard', 'Hat Parade', 'A time for students to show off their creative talents: they design hats and parade their creations in front of the whole school.'),
        ('fas fa-shirt', 'Open Day', 'Students may wear clothes other than the uniform, as long as they follow the dress code (long trousers or long skirts). They may watch a documentary or take part in art activities with classmates. Open days are usually at the end of each term.'),
        ('fas fa-palette', 'Art Festival', 'At the end of each academic year, T.I.S. holds its annual Art Festival to showcase art projects from the year. Students choose the projects that best show the skills and qualities they have learned.')]
EXTRA_P = ['In keeping with its mission of educating well-rounded individuals, <strong>T.I.S. considers extra-curricular activities</strong> essential to broadening students’ horizons.',
           '<strong>Various activities</strong> such as aerobics, basketball, volleyball, football, martial arts, science clubs, and arts and crafts are offered. Activities vary from year to year, based on students’ interests and the availability of activity sponsors. <strong>Places are given on a first-come, first-served basis</strong>, as activities have different capacities.']
CLUBS = [('fas fa-calendar-day', 'Thursday Activity Club', 'Upper Primary School', 'Extra-curricular activities on Thursday mornings. Students can join up to two activities.'),
         ('fas fa-clock', 'After School Activities', 'Upper School', 'Between 3:00 p.m. and 4:00 p.m. One after-school activity is allowed each term.')]
CLUBS_NOTE = 'Parents will be informed by <strong>email when these activities start</strong>.'
TRIPS = ['Students go on <strong>two recreational trips and one educational trip each term</strong>. Parents receive a <strong>trip permission slip to sign before their child may leave school</strong> with the class. <strong>Verbal permission is not accepted.</strong>']
TRIPS_NOTE = ('If a student does not return the <strong>signed permission slip</strong> before the trip day, the student will stay at school under the supervision of another teacher. '
              '<strong>If a parent does not wish their child to go on a trip</strong>, the child should stay at home on the day of the trip.')
COUNCIL_P = ['<strong>Keeping students</strong> in the <strong>decision-making process</strong> ensures that they feel ownership of, and a connection to, their school. <strong>Student representatives</strong> learn positive communication skills and represent their fellow students, <strong>voicing their concerns</strong> and ideas, which are <strong>addressed at monthly meetings</strong>.',
             'Having a <strong>Student Council in both the Middle and the Senior School</strong> has been a very rewarding experience for everyone and a <strong>great addition to the school’s success</strong>. So that members are chosen fairly, elections take place in <strong>three stages</strong>.']
COUNCIL_STAGES = [
    ('Stage I', 'Nominations and class vote',
     'Students who believe they are eligible to <strong>join the Student Council nominate themselves</strong>. Every student in each class votes for <strong>two nominees among their classmates</strong>. A list of nominees is made straight away and each student writes their choices on a ballot. Nominees may also vote for any two nominees, other than themselves. The ballots are counted by the Heads of Schools, and <strong>two students from each class are announced as winners</strong>.',
     'At the end of the first stage, students who pass Stage I move on to the next stage.'),
    ('Stage II', 'Campaigns and Election Day',
     'Between the first and second stages, <strong>nominees run campaigns</strong> to persuade their peers to vote for them. They design signs and hand out small gifts and treats to win votes, and they prepare a speech for <strong>Election Day</strong>: their name and class, a <strong>short explanation of why they should be a Student Council member</strong>, what they would do as members, and how they would make school days more interesting for everyone. Every student, <strong>except the nominees themselves</strong>, votes for their chosen nominees. The votes are counted officially by a team of members and the winners are announced the following week.',
     'These winners become the official members of the Student Council.'),
    ('Stage III', 'Officers chosen',
     'These elections choose the <strong>President, Vice President, Secretary and Treasurer</strong> of the Student Council. <strong>The core committee</strong> of experienced teachers decides unanimously which member takes each role, <strong>based on their understanding</strong> of each member’s personality.', '')]
COUNCIL_CLOSE = ('<strong>A Student Council logo</strong> and name tags are designed for every member, showing <strong>the student’s name</strong> and photo, along with the <strong>Student Council logo</strong>. '
                 'Members meet several times to gather ideas for events and suggest putting them into action. <strong>The Student Council plans as many</strong> events as possible during the school year, so that this successful and rewarding tradition <strong>continues for many years to come</strong>.')

# ================================================================== ACADEMIC RESOURCES (article 194 and the Downloads / Handbooks items)
AR_INTRO = 'Our homework policy, handbooks, calendars and the online areas students and parents use every day, in one place.'
RES = [('homework-policy', 'Homework Policy', 'fas fa-house-laptop', 'How homework works at T.I.S., and how parents, students and teachers each help.', '#homework-policy', False, ''),
       ('handbooks', 'Handbooks', 'fas fa-book', 'School handbooks for the T.I.S. community. Sign in with your school account to view them.', AL['handbooks'], False, 'Sign-in required'),
       ('agendas', 'Agendas &amp; Notifications', 'fas fa-list-check', 'Weekly agendas and notifications, on the T.I.S. Portal.', AL['agendas'], True, 'T.I.S. Portal'),
       ('calendars', 'Academic Calendars', 'fas fa-calendar-days', 'Term dates and holidays for every school year, ready to download (PDF).', '#academic-calendars', False, ''),
       ('stories', 'Stories', 'fas fa-book-open-reader', 'Stories to read and enjoy, on the T.I.S. Portal.', AL['stories'], True, 'T.I.S. Portal'),
       ('software', 'Software', 'fas fa-laptop-code', 'Software and apps used for learning, on the T.I.S. Portal.', AL['software'], True, 'T.I.S. Portal')]
HW_INTRO = ['<strong>Thamer International Schools believes</strong> that homework <strong>plays a vital role in teaching and learning</strong>. It also gives parents an excellent opportunity to <strong>see their child’s daily academic experience</strong>.',
            'The purpose of homework is to <strong>strengthen academic skills and reinforce concepts</strong> taught in school. Its value is supported by many research studies. <strong>Well-planned homework not only improves achievement</strong>, it also develops time management, self-discipline, independence, personal responsibility and the <strong>ability to follow directions and prioritise</strong>.',
            '<strong>This policy</strong> promotes <strong>sound homework practices and sets out the responsibilities</strong> of teachers in assigning suitable homework, of students in completing it, and of parents in <strong>encouraging and supporting their children</strong>.']
HW_ROLES = [
    ('parents', 'Parents', 'fas fa-people-roof', 'Parents’ role and responsibilities',
     ['It is the <strong>parent’s role to reinforce the importance of homework</strong> and encourage completing it on time. <strong>Parents need to monitor their child’s homework.</strong> If parents set rules at home about where, <strong>when and under what conditions their child does homework</strong>, it becomes routine and less of a burden. <strong>It is essential that parents give guidance, not answers.</strong> Parents are encouraged to use the school’s website to check agenda requirements <strong>when a child is absent</strong>.'],
     ('Homework tips for parents', ['Tell your child about the <strong>importance of a good education</strong> and the value of doing homework.',
                                    'Make sure your child has a <strong>quiet, well-lit place to do homework</strong>, and keep it the same place.',
                                    'Watch your child for <strong>signs of frustration</strong>. Suggest a short break and then return to the task.',
                                    'If your child is struggling to <strong>complete an assignment, you may need to contact their teacher</strong>.',
                                    'At different times <strong>during the school year, praise</strong> how well your child is doing.'])),
    ('students', 'Students', 'fas fa-user-graduate', 'Students’ role and responsibilities',
     ['It is the <strong>student’s responsibility to record their homework assignments</strong>. Students are encouraged to <strong>ask about any homework they find unclear</strong>. They are responsible for <strong>completing homework</strong> and handing it in on time. <strong>Students at all levels who have difficulty</strong> with their homework are encouraged to <strong>ask their teachers for help</strong>.',
      'In the early grades it is up to parents, and as students mature it is up to students themselves, to <strong>ask for homework missed through absence</strong>. Students who are ill may choose to complete homework while <strong>at home, depending on the illness</strong>.'], None),
    ('teachers', 'Teachers', 'fas fa-chalkboard-user', 'Teachers’ role and responsibilities',
     ['<strong>Teachers</strong> are responsible for <strong>setting meaningful homework for all students and giving the explanation</strong> and direction needed for students to complete it with reasonable success. Teachers keep in mind students with limited resources, such as internet access at home, and <strong>suggest how they might complete</strong> the work in school. <strong>Homework is checked and students are given feedback.</strong>',
      '<strong>Teachers</strong> are aware that <strong>illness may stop students from completing and returning homework straight away</strong> after sick days. <strong>Students</strong> may be given an extended, set period by the teacher to complete work assigned during their illness.'], None)]
HW_AMOUNT = ['The chart below <strong>suggests how much time to spend on homework at each grade level</strong>. These times are flexible, because <strong>students work at different rates</strong>. <strong>Many students prefer to do part of their homework in school, during study halls</strong> or other free times. Some prefer to <strong>finish homework in advance</strong> when they have commitments after school, such as sports competitions or family celebrations. <strong>Long-term projects need some planning</strong> by the student, <strong>knowing that other assignments must be completed too</strong>.',
             'To <strong>promote consistency and fairness</strong>, these times are guidelines; <strong>teachers may differ in how they set work</strong>. For example, some teachers choose not to set work at <strong>weekends or during holidays</strong>.']
HW_TIMES = [('KG2', 30), ('Grades 1–2', 45), ('Grade 3', 60), ('Grades 4–7', 90), ('Grades 8–12', 120)]
HW_TIMES_NOTE = 'These times <strong>do not include reading for pleasure</strong>. Some teachers may also set a <strong>specific amount of extra reading time</strong>.'
HW_READING = ['<strong>Homework</strong> often includes reading with follow-up questions about the text. <strong>Teachers and parents often stress</strong> the need to read the whole passage before answering any questions, <strong>yet students do not always do this</strong>. Teachers and parents both need to reinforce the right way to complete homework. <strong>It is a process students need to follow, not only to improve their comprehension but also to prepare for standardised tests.</strong>',
              '<strong>Most importantly</strong>, reading for pleasure is an extremely important pastime with a great impact on a student’s success. Pupils in Grades KG2 to 6 are given <strong>levelled reading books</strong>, with one session a week set aside for them. <strong>Parents should encourage their children to read these books every week and return them on time.</strong> Students in Grades 7–12 have easy access to the library, where <strong>a wealth of books awaits them</strong>.',
              '<strong>Research shows that students</strong> who read regularly are more <strong>successful at school and communicate more effectively</strong>. It is important for <strong>teachers and parents to keep encouraging students to read more, and often</strong>.']
CALS = [('English', '2026–2027'), ('English', '2025–2026'), ('English', '2023–2024'), ('Arabic', '2023–2024'), ('English', '2022–2023'), ('Arabic', '2022–2023'),
        ('English', '2021–2022'), ('English', '2020–2021'), ('English', '2019–2020'), ('English', '2018–2019'), ('English', '2017–2018'), ('English', '2016–2017'),
        ('English', '2015–2016'), ('English', '2014–2015')]
def cal_url(lang, year): return f'/academics/downloads/calendars/download-file?path=academic-calendar-{lang.lower()}-{year.replace("–", "-")}.pdf'
