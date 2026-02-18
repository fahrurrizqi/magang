I will implement the requested enhancements by upgrading the syllabus generation system to include detailed weakness analysis and user-defined duration.

### 1. User Interface Updates (`user/result.php`)
- **Add Configuration Modal**: Instead of generating immediately, clicking "Generate Study Plan" will open a modal dialog.
- **Input Field**: Users can specify "Total Meeting Hours" (e.g., 20 hours) to tailor the syllabus length.
- **Javascript Logic**: Capture the input and pass it to the generation backend.

### 2. Backend Logic Enhancements (`user/ajax_generate_syllabus.php`)
- **Granular Data Analysis**:
  - **Structure Section**: Calculate separate accuracy scores for **Part A** (Sentence Completion) and **Part B** (Written Expression/Error Recognition) to pinpoint specific grammar weaknesses.
  - **Difficulty Analysis**: If available, calculate performance based on question difficulty (Easy/Medium/Hard).
- **Enhanced AI Prompt**:
  - Inject the specific "Part A vs Part B" performance data.
  - Include the user's requested "Meeting Hours" constraint.
  - Instruct the AI to explicitly identify weaknesses (e.g., "Weak in Error Recognition") and structure the schedule to fit the exact hour count.

### 3. Syllabus Display Updates (`user/syllabus.php`)
- **Display Duration**: Show the total meeting hours in the header.
- **Detailed Analysis**: Render the AI's specific feedback on weaknesses (e.g., "Focus on Structure Part B").

### Implementation Steps
1.  **Modify `user/result.php`** to add the modal and update the JS handler.
2.  **Update `user/ajax_generate_syllabus.php`** to perform the SQL joins for granular analysis and update the prompt.
3.  **Verify** the flow by generating a new syllabus with a specific hour count.