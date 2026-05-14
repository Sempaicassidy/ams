<?php
include_once '../../../config/config.php';
// Load issues join to match index.php structure
$kbSql = "
  SELECT 
    i.id,
    i.description,
    i.issuetype,
    d.devname AS device_name,
    u1.lastname AS reported_by
  FROM isues i
  LEFT JOIN devices d ON d.id = i.devid
  LEFT JOIN users u1 ON u1.id = i.reportedby
  ORDER BY i.id DESC
";
$kbRes = $conn->query($kbSql);
if ($kbRes === false) {
  $kbError = $conn->error;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>PMCAM</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background-color: #e9ecef;
      color: #212529;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .sidebar {
      background: rgb(51, 127, 189);
      color: #fff;
      padding: 2rem 1rem;
      min-height: 100vh;
    }

    .sidebar h3 {
      font-size: 1.6rem;
      font-weight: bold;
      margin-bottom: 2rem;
      text-align: center;
    }

    .sidebar .nav-link {
      display: block;
      padding: 0.75rem 1rem;
      color: #e2e6ea;
      text-decoration: none;
      margin-bottom: 0.5rem;
      border-radius: 0.25rem;
      transition: background-color 0.3s ease, color 0.2s ease;
    }

    .sidebar .nav-link:hover,
    .sidebar .nav-link.active {
      background-color: #155d27;
      color: #fff;
    }

    main {
      padding: 2rem;
    }

    .table thead th {
      background-color: #337fbd;
      color: #fff;
    }

    #searchInput {
      max-width: 420px;
      margin-bottom: 1rem;
      border-radius: 25px;
      padding-left: 1.2rem;
    }
  </style>
</head>

<body>
  <div class="container-fluid">
    <div class="row">
      <!-- Sidebar -->
      <nav class="col-md-2 d-none d-md-block sidebar">
        <h3><i class="fas fa-tools"></i> Technician</h3>
        <ul class="nav flex-column">
          <li class="nav-item mb-2">
            <a href="index.php" class="nav-link"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
          </li>
          <li class="nav-item mb-2">
            <a href="index.php?open=report" class="nav-link"><i class="fas fa-file-alt me-2"></i> Submit Report</a>
          </li>
          <li class="nav-item mb-2">
            <a href="index.php?open=submitted" class="nav-link"><i class="fas fa-file-alt me-2"></i> Submitted Reports</a>
          </li>
          <li class="nav-item mb-2">
            <a href="index.php?open=view_requests" class="nav-link"><i class="fa fa-list me-2"></i> View Requests</a>
          </li>
          <li class="nav-item mb-2">
            <a href="index.php?open=new_request" class="nav-link"><i class="fa fa-clipboard me-2"></i> Request</a>
          </li>
          <li class="nav-item mb-2">
            <a href="issues.php" class="nav-link active"><i class="fas fa-book me-2"></i> Knowledge Base</a>
          </li>
          <li class="nav-item">
            <a href="../../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
          </li>
        </ul>
      </nav>

      <!-- Main content -->
      <main class="col-md-10 ms-sm-auto p-4">
        <h2>Knowledge Base</h2>
        <p class="text-muted">Find issues and solutions</p>

        <input type="text" id="searchInput" class="form-control" placeholder="Search by issue, device, location..." />
        <div class="input-group mt-2" style="max-width:720px;">
          <input type="text" id="globalSearchInput" class="form-control" placeholder="Search solutions online (e.g. ECG no display troubleshooting)">
          <button class="btn btn-outline-primary" type="button" id="globalSearchBtn">
            <i class="fas fa-search"></i> Search Solutions
          </button>
        </div>

        <div class="table-responsive mt-3">
          <table class="table table-striped table-hover align-middle">
            <thead>
              <tr>
                <th>ID</th>
                <th>Device</th>
                <th>Issue</th>
                <th>Reported By</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="issuesTableBody">
              <?php if (isset($kbError)): ?>
                <tr>
                  <td colspan="5" class="text-danger">Failed to load issues: <?php echo htmlspecialchars($kbError); ?></td>
                </tr>
              <?php elseif ($kbRes && $kbRes->num_rows > 0): ?>
                <?php while ($row = $kbRes->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($row['id']); ?></td>
                    <td><?php echo htmlspecialchars($row['device_name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($row['issuetype'] ?: ($row['description'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars($row['reported_by'] ?? ''); ?></td>
                    <td>
                      <button
                        class="btn btn-primary btn-sm btn-solution"
                        data-issue="<?php echo htmlspecialchars($row['issuetype'] ?: ($row['description'] ?? '')); ?>"
                        data-device="<?php echo htmlspecialchars($row['device_name'] ?? ''); ?>"
                        data-id="<?php echo htmlspecialchars($row['id']); ?>"
                        data-bs-toggle="modal"
                        data-bs-target="#solutionModal"
                      >View</button>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr>
                  <td colspan="5">No records found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Graphs removed per request -->
      </main>
    </div>
  </div>

  <!-- Solution Modal -->
  <div class="modal fade" id="solutionModal" tabindex="-1" aria-labelledby="solutionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="solutionModalLabel">AI Suggested Solution</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <h6 id="modalIssueTitle" class="mb-3"></h6>
          <div><strong>AI Suggestions:</strong></div>
          <p id="modalAISuggestion"></p>
          <div><strong>Recommended Tools:</strong></div>
          <ul id="modalToolsList"></ul>
          <div><strong>Tutorial Video:</strong></div>
          <div class="ratio ratio-16x9 mb-3">
            <iframe id="modalYoutubeVideo" src="" title="YouTube video player" allowfullscreen></iframe>
          </div>
          <hr />
          <div>
            <strong>Additional Resources:</strong>
            <ul>
              <li><a href="#" target="_blank" id="modalMoreLink1">Official Manual</a></li>
              <li><a href="#" target="_blank" id="modalMoreLink2">Troubleshooting Wiki</a></li>
            </ul>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button id="markResolvedBtn" type="button" class="btn btn-success">Mark as Resolved</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    const searchInput = document.getElementById('searchInput');
    const issuesTableBody = document.getElementById('issuesTableBody');

    // Client-side filter over rendered rows
    searchInput.addEventListener('input', function(e) {
      const q = e.target.value.toLowerCase();
      issuesTableBody.querySelectorAll('tr').forEach(tr => {
        const text = tr.innerText.toLowerCase();
        tr.style.display = text.includes(q) ? '' : 'none';
      });
    });

    // Modal population from data attributes
    const modalIssueTitle = document.getElementById('modalIssueTitle');
    const modalAISuggestion = document.getElementById('modalAISuggestion');
    const modalToolsList = document.getElementById('modalToolsList');
    const modalMoreLink1 = document.getElementById('modalMoreLink1');
    const modalMoreLink2 = document.getElementById('modalMoreLink2');
    const modalYoutubeVideo = document.getElementById('modalYoutubeVideo');
    const markResolvedBtn = document.getElementById('markResolvedBtn');
    const solutionModal = document.getElementById('solutionModal');
    const globalSearchInput = document.getElementById('globalSearchInput');
    const globalSearchBtn = document.getElementById('globalSearchBtn');

    issuesTableBody.addEventListener('click', async (e) => {
      const btn = e.target.closest('button.btn-solution');
      if (!btn) return;
      const issue = btn.getAttribute('data-issue') || '';
      const device = btn.getAttribute('data-device') || '';
      const id = btn.getAttribute('data-id') || '';
      modalIssueTitle.textContent = issue + (device ? (' - ' + device) : '') + (id ? (' (#' + id + ')') : '');
      // Build query and fetch online materials
      const q = `${device} ${issue} troubleshooting`.trim();
      modalAISuggestion.textContent = 'Loading suggestions...';
      modalToolsList.innerHTML = '';
      modalMoreLink1.href = '#';
      modalMoreLink2.href = '#';
      if (modalYoutubeVideo) modalYoutubeVideo.src = '';
      try {
        const resp = await fetch('../../../processors/kb_suggest.php?q=' + encodeURIComponent(q));
        if (!resp.ok) throw new Error('fetch_failed');
        const data = await resp.json();
        // Wikipedia summary and link
        if (data && data.summary) {
          modalAISuggestion.textContent = data.summary;
        } else {
          modalAISuggestion.textContent = 'No summary available for this query.';
        }
        if (data && data.wiki_url) {
          modalMoreLink1.href = data.wiki_url;
          modalMoreLink1.textContent = 'Wikipedia';
        } else {
          modalMoreLink1.href = '#';
          modalMoreLink1.textContent = 'Official Manual';
        }
        // YouTube
        if (data && data.video_embed && modalYoutubeVideo) {
          modalYoutubeVideo.src = data.video_embed;
        }
        if (data && data.youtube_url) {
          modalMoreLink2.href = data.youtube_url;
          modalMoreLink2.textContent = 'YouTube';
        } else {
          modalMoreLink2.href = '#';
          modalMoreLink2.textContent = 'Troubleshooting Wiki';
        }
      } catch (err) {
        modalAISuggestion.textContent = 'Failed to fetch online suggestions.';
      }
      const modalBody = document.querySelector('#solutionModal .modal-body');
      modalBody.scrollTop = 0;
    });

    markResolvedBtn.addEventListener('click', () => {
      alert('Issue marked as resolved. (Integration needed)');
      const modal = bootstrap.Modal.getInstance(solutionModal);
      modal.hide();
    });
    // Clear video when closed
    solutionModal.addEventListener('hidden.bs.modal', () => {
      if (modalYoutubeVideo) modalYoutubeVideo.src = '';
    });

    // Global solutions search
    async function runGlobalSearch() {
      const q = (globalSearchInput?.value || '').trim();
      if (!q) return;
      modalIssueTitle.textContent = q;
      modalAISuggestion.textContent = 'Loading suggestions...';
      modalMoreLink1.href = '#';
      modalMoreLink1.textContent = 'Wikipedia';
      modalMoreLink2.href = '#';
      modalMoreLink2.textContent = 'YouTube';
      if (modalYoutubeVideo) modalYoutubeVideo.src = '';
      try {
        const resp = await fetch('../../../processors/kb_suggest.php?q=' + encodeURIComponent(q));
        if (!resp.ok) throw new Error('fetch_failed');
        const data = await resp.json();
        modalAISuggestion.textContent = data?.summary || 'No summary available for this query.';
        if (data?.wiki_url) {
          modalMoreLink1.href = data.wiki_url;
        }
        if (data?.video_embed && modalYoutubeVideo) {
          modalYoutubeVideo.src = data.video_embed;
        }
        if (data?.youtube_url) {
          modalMoreLink2.href = data.youtube_url;
        }
      } catch (e) {
        modalAISuggestion.textContent = 'Failed to fetch online suggestions.';
      }
      const modal = new bootstrap.Modal(solutionModal);
      modal.show();
    }

    if (globalSearchBtn) {
      globalSearchBtn.addEventListener('click', runGlobalSearch);
    }
    if (globalSearchInput) {
      globalSearchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          runGlobalSearch();
        }
      });
    }
  </script>
</body>

</html>
