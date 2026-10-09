# Remove Feedback Submissions

```
cd D:\Xampp\htdocs\CampusFeed

& "D:\Xampp\mysql\bin\mysql.exe" -u root -p campusfeed -e "START TRANSACTION; DELETE FROM feedback_responses; DELETE FROM feedback_submissions; COMMIT; SELECT (SELECT COUNT(*) FROM feedback_responses) AS remaining_responses, (SELECT COUNT(*) FROM feedback_submissions) AS remaining_submissions;"
```

