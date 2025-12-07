<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>📅 Leave Calendar View</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css' rel='stylesheet' />
  <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js'></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    #calendar { max-width: 1000px; margin: 40px auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px #ccc; }
  </style>
</head>
<body class="bg-light">
<div class="container">
  <h3 class="mt-4">📆 Leave Calendar View</h3>
  <div id='calendar'></div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('calendar');
    const calendar = new FullCalendar.Calendar(calendarEl, {
      initialView: 'dayGridMonth',
      headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'dayGridMonth,timeGridWeek,listWeek'
      },
      events: 'get_leaves_json.php', // This fetches leave events as JSON
      eventColor: '#198754', // green
      eventClick: function(info) {
        alert("Leave Info:\n" + info.event.title + "\n" + info.event.start.toLocaleDateString() + " to " + info.event.end.toLocaleDateString());
      },
    });
    calendar.render();
  });
</script>
</body>
</html>
