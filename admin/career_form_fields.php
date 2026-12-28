<?php
require_once 'config.php';
checkAdminLogin();

$fieldFormError = null;
$fieldFormPayload = null;

// Save Form Field
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_field') {
        $allowedFieldTypes = ['text', 'textarea', 'select', 'radio', 'checkbox', 'file', 'date'];
        $fieldNameInput = strtolower(trim($_POST['field_name'] ?? ''));
        $fieldTypeInput = $_POST['field_type'] ?? '';
        $fieldOptionsInput = trim($_POST['options'] ?? '');
        $reservedFieldNames = [
            'full_name', 'mobile', 'email', 'current_city', 'dob', 'resume', 'photo',
            'qualification', 'passing_year', 'total_experience', 'current_company',
            'current_salary', 'expected_salary', 'notice_period', 'linkedin_url',
            'skills', 'address', 'submit_application', 'g-recaptcha-response'
        ];
        $optionValues = array_values(array_filter(array_map('trim', explode(',', $fieldOptionsInput))));
        $requestedFieldId = isset($_POST['field_id']) ? intval($_POST['field_id']) : 0;
        $requestedJobId = !empty($_POST['job_id']) ? intval($_POST['job_id']) : null;

        if (!preg_match('/^[a-z][a-z0-9_]{0,99}$/', $fieldNameInput)
            || in_array($fieldNameInput, $reservedFieldNames, true)
            || !in_array($fieldTypeInput, $allowedFieldTypes, true)
            || trim($_POST['label'] ?? '') === ''
            || (in_array($fieldTypeInput, ['select', 'radio', 'checkbox'], true) && !$optionValues)) {
            $fieldFormError = 'Use a valid, unique field name and label. Select, radio, and checkbox fields also need options.';
        }

        if ($fieldFormError === null) {
            if ($requestedJobId === null) {
                $collision = $conn->prepare(
                    "SELECT id FROM career_form_fields WHERE field_name = ? AND id <> ? LIMIT 1"
                );
                $collision->bind_param('si', $fieldNameInput, $requestedFieldId);
            } else {
                $collision = $conn->prepare(
                    "SELECT id FROM career_form_fields
                     WHERE field_name = ? AND id <> ? AND (job_id IS NULL OR job_id = ?) LIMIT 1"
                );
                $collision->bind_param('sii', $fieldNameInput, $requestedFieldId, $requestedJobId);
            }
            $collision->execute();
            if ($collision->get_result()->num_rows > 0) {
                $fieldFormError = 'That field name is already used by a form that overlaps this job.';
            }
            $collision->close();
        }

        if ($fieldFormError === null) {
        $id = isset($_POST['field_id']) ? intval($_POST['field_id']) : 0;
        $job_id = !empty($_POST['job_id']) ? intval($_POST['job_id']) : null;
        $field_name = $conn->real_escape_string($fieldNameInput);
        $field_type = $conn->real_escape_string($_POST['field_type']);
        $label = $conn->real_escape_string($_POST['label']);
        $placeholder = $conn->real_escape_string($_POST['placeholder']);
        $options = $conn->real_escape_string($_POST['options']); // CSV format from frontend mapped to JSON eventually, but keeping raw text is fine
        $is_required = isset($_POST['is_required']) ? 1 : 0;
        $is_enabled = isset($_POST['is_enabled']) ? 1 : 0;
        $display_order = intval($_POST['display_order']);

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE career_form_fields SET job_id=?, field_name=?, field_type=?, label=?, placeholder=?, options=?, is_required=?, display_order=?, is_enabled=? WHERE id=?");
            if($stmt) {
                $stmt->bind_param("isssssiiii", $job_id, $field_name, $field_type, $label, $placeholder, $options, $is_required, $display_order, $is_enabled, $id);
                $stmt->execute();
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO career_form_fields (job_id, field_name, field_type, label, placeholder, options, is_required, display_order, is_enabled) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if($stmt) {
                $stmt->bind_param("isssssiii", $job_id, $field_name, $field_type, $label, $placeholder, $options, $is_required, $display_order, $is_enabled);
                $stmt->execute();
            }
        }
        header("Location: career_form_fields.php?msg=saved");
        exit();
        }
    } elseif ($_POST['action'] === 'delete_field') {
        $id = intval($_POST['field_id']);
        $conn->query("DELETE FROM career_form_fields WHERE id = $id");
        header("Location: career_form_fields.php?msg=deleted");
        exit();
    }
}

if ($fieldFormError !== null && ($_POST['action'] ?? '') === 'save_field') {
    $fieldFormPayload = [
        'id' => (int) ($_POST['field_id'] ?? 0),
        'job_id' => $_POST['job_id'] ?? '',
        'field_name' => $_POST['field_name'] ?? '',
        'field_type' => $_POST['field_type'] ?? 'text',
        'label' => $_POST['label'] ?? '',
        'placeholder' => $_POST['placeholder'] ?? '',
        'options' => $_POST['options'] ?? '',
        'display_order' => $_POST['display_order'] ?? '10',
        'is_required' => isset($_POST['is_required']) ? 1 : 0,
        'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0
    ];
}

// Fetch Data
$fields = $conn->query("SELECT f.*, j.title as job_title FROM career_form_fields f LEFT JOIN career_jobs j ON f.job_id = j.id ORDER BY f.job_id ASC, f.display_order ASC");
$allJobs = $conn->query("SELECT id, title FROM career_jobs WHERE status IN ('Published', 'Draft', 'Paused')");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dynamic Form Editor - Infinity Computer</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary-color: #fb2a71; --main-bg: #f8fafc; }
        body { font-family: 'Outfit', sans-serif; background-color: var(--main-bg); color: #334155; }
        .navbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-bottom: 3px solid var(--primary-color); }
        .sidebar { background: #fff; min-height: calc(100vh - 70px); box-shadow: 2px 0 10px rgba(0,0,0,0.02); }
        .main-content { padding: 2rem; }
        .brand-text { font-size: 1.25rem; font-weight: 800; background: linear-gradient(90deg, #fb2a71, #ff0000); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
    </style>
</head>
<body>

    <?php require __DIR__ . '/career_navigation.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <div class="col-12 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">Dynamic Form Strategy</h2>
                        <p class="text-muted small">Configure which questions are asked generically or specifically per job.</p>
                    </div>
                    <button class="btn btn-primary rounded-pill px-4" onclick="openFieldModal()">
                        <i class="fa-solid fa-plus me-2"></i> Add Field Rule
                    </button>
                </div>

                <?php if($fieldFormError !== null): ?>
                    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($fieldFormError, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <?php if(isset($_GET['msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        Saved configuration.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Scope</th>
                                    <th>Field Label</th>
                                    <th>Input Type</th>
                                    <th>Variable Name</th>
                                    <th>Required</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($fields && $fields->num_rows > 0): ?>
                                    <?php while($f = $fields->fetch_assoc()): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <?php if(empty($f['job_id'])): ?>
                                                <span class="badge bg-secondary">Global (All Jobs)</span>
                                            <?php else: ?>
                                                <span class="badge bg-info text-dark">Job Specific</span><br>
                                                <small class="text-muted fw-bold"><?php echo htmlspecialchars($f['job_title']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold"><?php echo htmlspecialchars($f['label']); ?></td>
                                        <td><code><?php echo $f['field_type']; ?></code></td>
                                        <td><?php echo htmlspecialchars($f['field_name']); ?></td>
                                        <td>
                                            <?php echo ($f['is_required']) ? '<i class="fa-solid fa-asterisk text-danger" title="Required"></i> Yes' : '<span class="text-muted">No</span>'; ?>
                                        </td>
                                        <td>
                                            <?php echo ($f['is_enabled']) ? '<span class="badge bg-success rounded-pill">Active</span>' : '<span class="badge bg-danger rounded-pill">Disabled</span>'; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <button class="btn btn-sm btn-outline-secondary rounded-circle" aria-label="Edit" onclick="editField(<?php echo htmlspecialchars(json_encode($f)); ?>)">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form method="POST" action="career_form_fields.php" class="d-inline ms-1" onsubmit="return confirm('Deleting a field will remove it from future applications. Existing application unstructured data might be orphaned. Continue?');">
                                                <input type="hidden" name="action" value="delete_field">
                                                <input type="hidden" name="field_id" value="<?php echo $f['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="fa-solid fa-keyboard fs-2 mb-3 d-block"></i>
                                            <p>No dynamic properties configured. Standard hardcoded fields apply.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Field Modal -->
    <div class="modal fade" id="fieldModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
          <form method="POST" action="career_form_fields.php">
            <input type="hidden" name="action" value="save_field">
            <input type="hidden" name="field_id" id="modal_field_id" value="0">
            
            <div class="modal-header border-0 bg-light">
              <h5 class="modal-title fw-bold" id="modal_title">Field Strategy Config</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4">
              <div class="row g-4">
                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Link to Job / Scope (Optional)</label>
                      <select class="form-select" name="job_id" id="inp_job_id">
                          <option value="">-- Apply to ALL Jobs Globally --</option>
                          <?php if($allJobs && $allJobs->num_rows > 0): $allJobs->data_seek(0); while($j = $allJobs->fetch_assoc()): ?>
                              <option value="<?php echo $j['id']; ?>"><?php echo htmlspecialchars($j['title']); ?></option>
                          <?php endwhile; endif; ?>
                      </select>
                  </div>
                  
                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Internal Variable ID</label>
                      <input type="text" class="form-control" name="field_name" id="inp_field_name" placeholder="e.g. driving_license" pattern="[a-zA-Z][a-zA-Z0-9_]{0,99}" maxlength="100" required>
                      <small class="text-muted">No spaces, letters & underscores only. Must be unique.</small>
                  </div>

                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Display Label (Question)</label>
                      <input type="text" class="form-control" name="label" id="inp_label" placeholder="e.g. Do you have a Driving License?" required>
                  </div>

                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Field Type</label>
                      <select class="form-select" name="field_type" id="inp_field_type" required>
                          <option value="text">Short Text</option>
                          <option value="textarea">Paragraph / Long Text</option>
                          <option value="select">Dropdown Select</option>
                          <option value="radio">Radio Buttons</option>
                          <option value="checkbox">Multi Checkboxes</option>
                          <option value="file">File Upload (.pdf / .png / .jpg)</option>
                          <option value="date">Date Picker</option>
                      </select>
                  </div>

                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Options (Comma separated)</label>
                      <input type="text" class="form-control" name="options" id="inp_options" placeholder="e.g. Yes, No, Maybe">
                      <small class="text-muted">Only required if Select, Radio, or Checkbox</small>
                  </div>

                  <div class="col-md-6">
                      <label class="form-label form-label-sm fw-bold">Placeholder</label>
                      <input type="text" class="form-control" name="placeholder" id="inp_placeholder">
                  </div>
                  
                  <div class="col-md-4">
                      <label class="form-label form-label-sm fw-bold">Display Order (Sort weight)</label>
                      <input type="number" class="form-control" name="display_order" id="inp_display_order" value="10">
                  </div>

                  <div class="col-md-8 pt-4">
                      <div class="form-check form-switch form-check-inline me-4">
                          <input class="form-check-input" type="checkbox" name="is_required" id="inp_is_required" value="1" checked>
                          <label class="form-check-label fw-bold">Mandatory Field</label>
                      </div>
                      <div class="form-check form-switch form-check-inline">
                          <input class="form-check-input" type="checkbox" name="is_enabled" id="inp_is_enabled" value="1" checked>
                          <label class="form-check-label fw-bold">Active in Form</label>
                      </div>
                  </div>

              </div>
            </div>
            <div class="modal-footer border-0">
              <button type="submit" class="btn btn-primary rounded-pill px-4 w-100">Save Configuration</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const fieldModal = new bootstrap.Modal(document.getElementById('fieldModal'));
        
        function openFieldModal() {
            document.getElementById('modal_field_id').value = 0;
            document.getElementById('inp_job_id').value = '';
            document.getElementById('inp_field_name').value = '';
            document.getElementById('inp_label').value = '';
            document.getElementById('inp_field_type').value = 'text';
            document.getElementById('inp_options').value = '';
            document.getElementById('inp_placeholder').value = '';
            document.getElementById('inp_display_order').value = '10';
            document.getElementById('inp_is_required').checked = true;
            document.getElementById('inp_is_enabled').checked = true;
            fieldModal.show();
        }

        function editField(field) {
            document.getElementById('modal_field_id').value = field.id;
            document.getElementById('inp_job_id').value = field.job_id || '';
            document.getElementById('inp_field_name').value = field.field_name;
            document.getElementById('inp_label').value = field.label;
            document.getElementById('inp_field_type').value = field.field_type;
            document.getElementById('inp_options').value = field.options;
            document.getElementById('inp_placeholder').value = field.placeholder;
            document.getElementById('inp_display_order').value = field.display_order;
            document.getElementById('inp_is_required').checked = (field.is_required == 1);
            document.getElementById('inp_is_enabled').checked = (field.is_enabled == 1);
            fieldModal.show();
        }
        <?php if ($fieldFormPayload !== null): ?>
        editField(<?php echo json_encode($fieldFormPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>);
        <?php endif; ?>
    </script>
</body>
</html>
