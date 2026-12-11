# Career matching rules
Code: `app/Services/CareerMatcher.php`. No AI or external service takes part in matching. (The optional AI feature only helps the Admin draft catalogue entries, which are reviewed before saving.)

Levels: 1 Beginner, 2 Basic, 3 Intermediate, 4 Advanced.

- **Skills** = sum(weight x min(student level / needed level, 1)) / sum(weight). Default weights: required 2, preferred 1.
- **Interests** = career interests the student chose / all interests of the career.
- **Career field** (for example Education or Healthcare) = 1 if the career's field was chosen, else 0.
- **Score** = weighted average of the three using the student's priorities (default 3, 2, 1; range 0-5, not all zero).
- A component is left out when the student or the career has no data for it.
- Default bands: Strong >= 75, Moderate >= 50, Developing >= 25, Low < 25.
- The Admin can change skill weights and band thresholds under Settings. Examples below use the defaults.
- No scores are shown when the student has no skills, interests and career fields.
- Courses linked to careers (Admin) are for information only. Matching does not read them.
- Each match explains skills met, partly met and missing, and names projects that demonstrate them. Project evidence is informational and does not change the score.
- Skill readiness (goals) uses the Skills component only.

Example (demo student Alex, Web Developer): skills 8.5/9 = 94%; score (3 x 0.944 + 2 x 1 + 1 x 1) / 6 = 97%.
