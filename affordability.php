<?php
require 'config/db.php';
require 'includes/functions.php';
$page_title = 'Affordability Calculator';
require 'includes/header.php';
?>

<div class="container mt-4 mb-5">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="index.php">Home</a></li>
      <li class="breadcrumb-item active" aria-current="page">Affordability Calculator</li>
    </ol>
  </nav>

  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="card p-4">
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-sack-dollar text-muted"></i> How Much Can I Borrow?</h3>
        <p class="text-muted mb-4">Get a quick estimate of your home loan eligibility based on your monthly income and existing obligations.</p>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Monthly Net Income (₹)</label>
            <input type="number" id="income" class="form-control" value="80000" step="1000">
          </div>
          <div class="col-md-6">
            <label class="form-label">Existing Monthly EMIs / Obligations (₹)</label>
            <input type="number" id="obligations" class="form-control" value="0" step="500">
          </div>
          <div class="col-md-4">
            <label class="form-label">Interest Rate (% p.a.)</label>
            <input type="number" id="rate" class="form-control" value="8.5" step="0.1">
          </div>
          <div class="col-md-4">
            <label class="form-label">Loan Tenure (years)</label>
            <input type="number" id="tenure" class="form-control" value="20" step="1">
          </div>
          <div class="col-md-4">
            <label class="form-label">Max EMI as % of Income</label>
            <select id="emiRatio" class="form-select">
              <option value="0.4">40% (Conservative)</option>
              <option value="0.5" selected>50% (Standard)</option>
              <option value="0.6">60% (Aggressive)</option>
            </select>
          </div>
        </div>

        <button class="btn btn-primary-custom w-100 mt-4" onclick="calculateAffordability()">Calculate Eligibility</button>

        <div id="resultBox" class="d-none mt-4 pt-4 border-top">
          <div class="row text-center">
            <div class="col-md-4 mb-3">
              <p class="text-muted small mb-1">Maximum Affordable EMI</p>
              <h4 class="fw-bold" id="maxEmi">₹0</h4>
            </div>
            <div class="col-md-4 mb-3">
              <p class="text-muted small mb-1">Estimated Loan Eligibility</p>
              <h4 class="fw-bold property-price" id="loanEligibility">₹0</h4>
            </div>
            <div class="col-md-4 mb-3">
              <p class="text-muted small mb-1">With 20% Down Payment, Budget Up To</p>
              <h4 class="fw-bold" id="totalBudget">₹0</h4>
            </div>
          </div>
          <div class="text-center mt-3">
            <a href="listings.php" class="btn btn-outline-primary" id="browseLink">Browse Properties in This Range</a>
          </div>
        </div>

        <small class="text-muted mt-4 d-block">
          This is an indicative estimate for planning purposes only, not a loan offer or guarantee of eligibility.
          Actual eligibility depends on your lender's credit policy, credit score, and documentation.
        </small>
      </div>
    </div>
  </div>
</div>

<script>
function formatINR(num) {
  return '₹' + Math.round(num).toLocaleString('en-IN');
}

function calculateAffordability() {
  var income = parseFloat(document.getElementById('income').value) || 0;
  var obligations = parseFloat(document.getElementById('obligations').value) || 0;
  var annualRate = parseFloat(document.getElementById('rate').value) || 0;
  var years = parseFloat(document.getElementById('tenure').value) || 0;
  var emiRatio = parseFloat(document.getElementById('emiRatio').value) || 0.5;

  var maxEmi = Math.max(0, (income * emiRatio) - obligations);
  var r = annualRate / 12 / 100;
  var n = years * 12;

  var loanEligibility = 0;
  if (maxEmi > 0 && r > 0 && n > 0) {
    loanEligibility = maxEmi * (Math.pow(1 + r, n) - 1) / (r * Math.pow(1 + r, n));
  } else if (maxEmi > 0 && n > 0) {
    loanEligibility = maxEmi * n;
  }

  var totalBudget = loanEligibility / 0.8; // assuming loan covers 80% (20% down payment)

  document.getElementById('maxEmi').textContent = formatINR(maxEmi);
  document.getElementById('loanEligibility').textContent = formatINR(loanEligibility);
  document.getElementById('totalBudget').textContent = formatINR(totalBudget);
  document.getElementById('browseLink').href = 'listings.php?max_price=' + Math.round(totalBudget);
  document.getElementById('resultBox').classList.remove('d-none');
}
</script>

<?php require 'includes/footer.php'; ?>
