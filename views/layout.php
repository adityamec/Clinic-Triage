<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Clinic Triage Tracker</title>
<style>
  * { box-sizing: border-box; }
  body { margin: 0; font: 15px/1.5 "Segoe UI", system-ui, sans-serif; background: #f3f6f7; color: #17303a; }
  main { max-width: 1100px; margin: auto; padding: 20px; }
  h1 { border-bottom: 4px solid #0f6e78; padding-bottom: 8px; }
  .stats, .fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; }
  .card, section { background: #fff; border: 1px solid #d5e0e3; border-radius: 6px; padding: 14px; }
  .card strong { display: block; font-size: 1.6rem; }
  section { margin-top: 18px; }
  input, select, button { font: inherit; padding: 7px 10px; border: 1px solid #9fb3b9; border-radius: 4px; }
  label input, label select { display: block; width: 100%; }
  button { background: #0f6e78; color: #fff; border-color: #0f6e78; cursor: pointer; }
  button.danger { background: #a61b29; border-color: #a61b29; }
  .scroll { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; }
  th, td { text-align: left; padding: 9px; border-bottom: 1px solid #e3eaec; vertical-align: top; }
  tr.Critical td:first-child { border-left: 6px solid #c62031; }
  tr.Urgent td:first-child { border-left: 6px solid #e59500; }
  tr.Normal td:first-child { border-left: 6px solid #2e8b57; }
  td form { display: inline-block; }
  details { display: inline-block; }
  summary { cursor: pointer; color: #a61b29; padding: 7px; }
  .ok { background: #dff3e4; padding: 10px; }
  .error { background: #fbe1e3; padding: 10px; }
</style>
</head>
<body>
<main>
  <h1>Clinic Patient Triage &amp; Appointment Tracker</h1>
  <?= $content /* already escaped inside the view */ ?>
</main>
</body>
</html>
