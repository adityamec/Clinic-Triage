<?php /** Variables come from public/index.php. Every dynamic value goes through e(). */ ?>
<?php if ($message): ?><p class="ok"><?= e($message) ?></p><?php endif; ?>
<?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach; ?>

<div class="stats">
  <div class="card">Total patients <strong><?= e($stats['total']) ?></strong></div>
  <div class="card">Urgent or critical <strong><?= e(number_format($stats['urgentPercent'], 1)) ?>%</strong></div>
  <div class="card">Average fee <strong><?= e(number_format($stats['avgFeePaise'] / 100, 2)) ?></strong></div>
  <div class="card">Busiest department <strong><?= e($stats['busiest']) ?></strong></div>
</div>

<section>
  <h2>New appointment</h2>
  <form method="post" action="/">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="create">
    <div class="fields">
      <label>Patient name
        <input name="patient_name" required maxlength="100" value="<?= e(input($old, 'patient_name')) ?>"></label>
      <label>Age
        <input type="number" name="age" min="0" max="120" required value="<?= e(input($old, 'age')) ?>"></label>
      <?php foreach (['department' => Department::cases(), 'priority' => Priority::cases()] as $field => $cases): ?>
        <label><?= e(ucfirst($field)) ?>
          <select name="<?= e($field) ?>">
            <?php foreach ($cases as $case): ?>
              <option <?= input($old, $field) === $case->value ? 'selected' : '' ?>><?= e($case->value) ?></option>
            <?php endforeach; ?>
          </select></label>
      <?php endforeach; ?>
      <label>Consultation fee
        <input type="number" name="fee" min="0" step="0.01" required value="<?= e(input($old, 'fee')) ?>"></label>
      <label>Visit date
        <input type="date" name="visit_date" required value="<?= e(input($old, 'visit_date') ?: date('Y-m-d')) ?>"></label>
    </div>
    <p><button>Create appointment</button></p>
  </form>
</section>

<section>
  <h2>Appointments</h2>
  <form method="get" action="/">
    <input name="q" placeholder="Search patient name" aria-label="Search patient name" value="<?= e($filters['q']) ?>">
    <?php foreach (['department' => Department::cases(), 'priority' => Priority::cases(), 'status' => Status::cases()] as $field => $cases): ?>
      <select name="<?= e($field) ?>" aria-label="<?= e($field) ?>">
        <option value="">Any <?= e($field) ?></option>
        <?php foreach ($cases as $case): ?>
          <option <?= $filters[$field] === $case->value ? 'selected' : '' ?>><?= e($case->value) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endforeach; ?>
    <button>Filter</button> <a href="/">Clear</a>
  </form>

  <div class="scroll">
  <table>
    <tr><th>Patient</th><th>Age</th><th>Department</th><th>Priority</th><th>Fee</th><th>Visit date</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($appointments as $a): ?>
      <tr class="<?= e($a['priority']) ?>">
        <td><?= e($a['patient_name']) ?></td>
        <td><?= e($a['age']) ?></td>
        <td><?= e($a['department']) ?></td>
        <td><?= e($a['priority']) ?></td>
        <td><?= e(number_format($a['fee_paise'] / 100, 2)) ?></td>
        <td><?= e($a['visit_date']) ?></td>
        <td><?= e($a['status']) ?></td>
        <td>
          <?php if ($a['status'] === Status::Waiting->value): ?>
            <form method="post" action="/">
              <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
              <input type="hidden" name="id" value="<?= e($a['id']) ?>">
              <button name="action" value="complete">Mark completed</button>
            </form>
          <?php endif; ?>
          <!-- <details> gives a confirm step without any JavaScript -->
          <details>
            <summary>Delete</summary>
            <form method="post" action="/">
              <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
              <input type="hidden" name="id" value="<?= e($a['id']) ?>">
              <button class="danger" name="action" value="delete">Confirm delete</button>
            </form>
          </details>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <?php if (!$appointments): ?><p>No appointments match. Clear the filters or create one above.</p><?php endif; ?>
</section>
