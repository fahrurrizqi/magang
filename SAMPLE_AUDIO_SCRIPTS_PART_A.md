# TOEFL ITP Part A - Sample Audio Scripts & Questions

## READY-TO-USE AUDIO SCRIPTS (Part A)

### Script 1: Parking on Campus

**Speakers:** Man, Woman  
**Duration:** ~20 seconds  
**Topic:** Campus parking fee increase

```
Man: Did you hear they're raising parking fees next semester?
Woman: Yeah, I know. I think I'll just start taking the bus instead.

Narrator: What will the woman probably do?
```

**Question:** What will the woman probably do?
- (A) Buy a parking permit
- (B) Drive less often
- (C) Take public transportation ✓
- (D) Complain to administration

---

### Script 2: Library Books

**Speakers:** Woman, Man  
**Duration:** ~18 seconds  
**Topic:** Overdue library book

```
Woman: I need to return this book, but it's already three days overdue.
Man: You'd better do it soon. The fines really add up after a week.

Narrator: What does the man imply?
```

**Question:** What does the man imply?
- (A) The book isn't overdue yet
- (B) The fine will increase
- (C) The library is closed
- (D) She should keep the book

**Correct Answer:** B

---

### Script 3: Class Schedule

**Speakers:** Man, Woman  
**Duration:** ~22 seconds  
**Topic:** Course conflict

```
Man: I wanted to take Professor Smith's history class, but it conflicts with my chemistry lab.
Woman: Why don't you check if there's an evening section?

Narrator: What does the woman suggest the man do?
```

**Question:** What does the woman suggest the man do?
- (A) Drop chemistry class
- (B) Talk to Professor Smith
- (C) Look for another section ✓
- (D) Change his major

---

### Script 4: Assignment Deadline

**Speakers:** Woman, Man  
**Duration:** ~20 seconds  
**Topic:** Essay due date

```
Woman: When is the English essay due? I thought it was Friday.
Man: It was, but Professor Lee moved it to Monday because of the holiday.

Narrator: What does the man mean?
```

**Question:** What does the man mean?
- (A) The essay is due Friday
- (B) The deadline was extended ✓
- (C) There is no holiday
- (D) Professor Lee is absent

---

### Script 5: Cafeteria Food

**Speakers:** Man, Woman  
**Duration:** ~19 seconds  
**Topic:** Lunch options

```
Man: The cafeteria food is terrible today. Want to get pizza instead?
Woman: Sure, but I only have about 20 minutes before my next class.

Narrator: What will the speakers probably do?
```

**Question:** What will the speakers probably do?
- (A) Eat in the cafeteria
- (B) Skip lunch
- (C) Order pizza quickly ✓
- (D) Go to class early

---

### Script 6: Gym Membership

**Speakers:** Woman, Man  
**Duration:** ~23 seconds  
**Topic:** Student discount

```
Woman: I'm thinking about joining the gym downtown.
Man: Don't forget to bring your student ID. They give a pretty good discount.

Narrator: What does the man mean?
```

**Question:** What does the man mean?
- (A) The gym is too expensive
- (B) Student ID is required
- (C) She can save money ✓
- (D) He will join with her

---

### Script 7: Study Group

**Speakers:** Man, Woman  
**Duration:** ~21 seconds  
**Topic:** Exam preparation

```
Man: Are you going to the study group tonight for the math exam?
Woman: I'd like to, but I have to work until nine.

Narrator: What is the woman's problem?
```

**Question:** What is the woman's problem?
- (A) She doesn't need to study
- (B) She has a work conflict ✓
- (C) She failed the exam
- (D) She can't find the group

---

### Script 8: Computer Lab

**Speakers:** Woman, Man  
**Duration:** ~20 seconds  
**Topic:** Lab hours

```
Woman: Is the computer lab open on weekends?
Man: Only on Saturdays until 6 PM. It's closed all day Sunday.

Narrator: According to the man, when is the lab closed?
```

**Question:** According to the man, when is the lab closed?
- (A) Saturdays only
- (B) After 6 PM Saturday
- (C) All day Sunday ✓
- (D) Every weekend

---

### Script 9: Weather Plans

**Speakers:** Man, Woman  
**Duration:** ~18 seconds  
**Topic:** Outdoor activity

```
Man: Want to play tennis this afternoon?
Woman: I'd love to, but it's supposed to rain all day.

Narrator: What does the woman imply?
```

**Question:** What does the woman imply?
- (A) She doesn't like tennis
- (B) She's busy this afternoon
- (C) The weather is bad ✓
- (D) She prefers indoor sports

---

### Script 10: Textbook Prices

**Speakers:** Woman, Man  
**Duration:** ~22 seconds  
**Topic:** Used books

```
Woman: I can't believe how expensive the textbooks are this semester!
Man: You should check the used bookstore. I saved over a hundred dollars there.

Narrator: What does the man suggest?
```

**Question:** What does the man suggest?
- (A) Buy new textbooks
- (B) Share books with others
- (C) Purchase used books ✓
- (D) Order online

---

## RECORDING GUIDELINES

### Voice Talent Requirements:
- **Man's Voice:** Clear, medium-low pitch, natural American accent
- **Woman's Voice:** Clear, medium-high pitch, natural American accent
- **Narrator:** Professional, neutral tone, clear enunciation

### Technical Specifications:
- **Format:** MP3, 128-192 kbps
- **Sample Rate:** 44.1 kHz
- **Channels:** Stereo
- **Duration:** 15-25 seconds (Part A), 2-3 minutes (Part B/C)

### Recording Tips:
1. **Environment:** Quiet room, no echo or background noise
2. **Equipment:** Good quality microphone (USB mic minimum)
3. **Pacing:** Natural conversational speed, clear pronunciation
4. **Pauses:** Brief pause after each speaker (0.5 seconds)
5. **Narrator:** 2-second pause before narrator asks question

### Quality Checklist:
- [ ] No background noise (AC, traffic, etc.)
- [ ] No echo or reverb
- [ ] Clear pronunciation of all words
- [ ] Natural intonation and rhythm
- [ ] Appropriate volume levels (not too loud/soft)
- [ ] Question is clearly audible

---

## FILE NAMING CONVENTION

```
PartA_[number]_[topic_keywords].mp3

Examples:
PartA_01_parking_fees.mp3
PartA_02_library_books.mp3
PartA_03_class_schedule.mp3
```

---

## ADDITIONAL PART A TOPICS (Scripts 11-30)

### Campus Life Topics:
11. Dormitory roommate issues
12. Campus shuttle bus schedule
13. Student ID card replacement
14. Lost and found inquiry
15. Campus event invitation

### Academic Topics:
16. Office hours appointment
17. Grade inquiry
18. Group project coordination
19. Lab report deadline
20. Research paper topic

### Daily Life Topics:
21. Movie plans tonight
22. Laundry room availability
23. Post office hours
24. Bank ATM location
25. Restaurant recommendation

### Services Topics:
26. Health center appointment
27. Career counseling session
28. Tutoring services
29. Campus bookstore return
30. Technology help desk

---

## SQL INSERT TEMPLATE

After recording audio and uploading to `/uploads/audio/`, use this SQL:

```sql
-- Insert audio file
INSERT INTO audio_listening 
(judul, tipe_part, part_type, file_path, transcript, questions_per_audio, duration_seconds) 
VALUES 
('Parking Fee Increase', 'A', 'A', 'PartA_01_parking_fees.mp3', 
 'Man: Did you hear they''re raising parking fees next semester?\nWoman: Yeah, I know. I think I''ll just start taking the bus instead.',
 1, 20);

-- Get the audio ID
SET @audio_id = LAST_INSERT_ID();

-- Insert question
INSERT INTO soal_listening 
(id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, difficulty, question_type, toefl_compliant)
VALUES
(@audio_id, 
 'What will the woman probably do?',
 'Buy a parking permit',
 'Drive less often',
 'Take public transportation',
 'Complain to administration',
 'C', 'medium', 'will_do', 1);
```

---

## QUALITY ASSURANCE CHECKLIST

Before uploading to production:

### Audio Quality:
- [ ] Clear audio, no distortion
- [ ] Appropriate volume
- [ ] No background noise
- [ ] Natural pacing and intonation

### Question Quality:
- [ ] Uses TOEFL template
- [ ] Options are SHORT (max 7 words)
- [ ] Parallel structure in options
- [ ] One clearly correct answer
- [ ] Three plausible distractors
- [ ] Tests inference, not just memory

### Database Compliance:
- [ ] `toefl_compliant = 1`
- [ ] `question_type` set correctly
- [ ] `part_type = 'A'`
- [ ] `questions_per_audio = 1`

---

## NEXT STEPS

1. **Record these 10 scripts** (or hire voice talent)
2. **Upload audio files** to `/uploads/audio/`
3. **Insert into database** using SQL template
4. **Test in user interface** - play audio, verify questions display
5. **Repeat for scripts 11-30**

**Estimated Time:**
- Recording: 10 scripts × 5 min = 50 minutes
- Editing: 10 scripts × 3 min = 30 minutes  
- Uploading & DB: 10 scripts × 2 min = 20 minutes
- **Total: ~2 hours for 10 complete Part A questions**
