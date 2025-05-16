<?php
session_start();

// Initialize or load history
if (!isset($_SESSION['history'])) {
    $_SESSION['history'] = [];
}

// Clear history if requested
if (isset($_GET['clear_history'])) {
    $_SESSION['history'] = [];
    header('Location: '.str_replace('?clear_history=1', '', $_SERVER['REQUEST_URI']));
    exit;
}

// Process form submission
$failure_rate = $mttf = $reliability = null;
$total_hours = $num_failures = $operating_time = $shape = $scale = 0;
$distribution = $_POST['distribution'] ?? 'exponential';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['calculate'])) {
    $total_hours = floatval($_POST['total_hours']);
    $num_failures = floatval($_POST['num_failures']);
    $operating_time = floatval($_POST['operating_time']);
    $shape = floatval($_POST['shape']);
    $scale = floatval($_POST['scale']);
    $distribution = $_POST['distribution'];

    if ($total_hours > 0 && $num_failures >= 0) {
        $failure_rate = $num_failures / $total_hours;
        $mttf = $total_hours / ($num_failures > 0 ? $num_failures : 1);
        $time = $operating_time > 0 ? $operating_time : $mttf;

        switch ($distribution) {
            case 'exponential':
                $reliability = exp(-$failure_rate * $time);
                break;
            case 'gamma':
                if ($shape > 0 && $scale > 0) {
                    $reliability = 1 - gammainc($time / $scale, $shape);
                }
                break;
            case 'normal':
                if ($mttf > 0 && $scale > 0) {
                    $reliability = 1 - (1 + erf(($time - $mttf) / ($scale * sqrt(2)))) / 2;
                }
                break;
            case 'weibull':
                if ($shape > 0 && $scale > 0) {
                    $reliability = exp(-pow($time / $scale, $shape));
                }
                break;
            default:
                $reliability = exp(-$failure_rate * $time);
        }

        // Store in history
        $history_entry = [
            'time' => date('Y-m-d H:i:s'),
            'distribution' => $distribution,
            'failure_rate' => $failure_rate,
            'mttf' => $mttf,
            'reliability' => $reliability,
            'time_input' => $time,
            'total_hours' => $total_hours,
            'num_failures' => $num_failures,
            'shape' => $shape,
            'scale' => $scale
        ];
        array_unshift($_SESSION['history'], $history_entry);
        
        // Keep only last 10 entries
        $_SESSION['history'] = array_slice($_SESSION['history'], 0, 10);
    }
}

// Simplified approximations
function gammainc($x, $a) { return $x > 0 && $a > 0 ? 1 - exp(-$x) * pow($x, $a-1) / gamma($a) : 0; }
function erf($x) { return 2 / sqrt(M_PI) * $x - $x * pow(1 - exp(-$x * $x), 2); }
?>

<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reliability Analysis Calculator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --success-color: #4cc9f0;
            --warning-color: #f72585;
        }
        
        body {
            background: linear-gradient(135deg, #f0f4f8, #ffffff);
            font-family: 'Tajawal', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--dark-color);
            min-height: 100vh;
            direction: ltr;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2.5rem 0;
            border-radius: 0 0 1rem 1rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 30%, rgba(255,255,255,0.1) 0%, transparent 40%);
        }
        
        .card {
            background: white;
            border: none;
            border-radius: 0.75rem;
            padding: 1.75rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.05);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            border-left: 4px solid var(--primary-color);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.6rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.3);
        }
        
        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(72, 149, 239, 0.25);
        }
        
        .result-badge {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary-color);
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 600;
        }
        
        .nav-tabs .nav-link {
            color: var(--dark-color);
            border: none;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
            background: transparent;
        }
        
        .history-item {
            border-left: 3px solid var(--accent-color);
            padding-left: 1rem;
            margin-bottom: 1rem;
            transition: all 0.2s ease;
        }
        
        .history-item:hover {
            transform: translateX(5px);
        }
        
        .feature-icon {
            width: 3rem;
            height: 3rem;
            border-radius: 0.75rem;
            background-color: rgba(67, 97, 238, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            color: var(--primary-color);
            font-size: 1.5rem;
        }
        
        .tooltip-icon {
            color: var(--accent-color);
            cursor: pointer;
            margin-left: 0.5rem;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out forwards;
        }
        
        .distribution-card {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .distribution-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .distribution-card.active {
            border-left: 4px solid var(--warning-color);
        }
        
        .arabic-tooltip {
            position: absolute;
            right: 100%;
            top: 50%;
            transform: translateY(-50%);
            margin-right: 10px;
            white-space: nowrap;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
            opacity: 0;
            transition: opacity 0.3s;
            pointer-events: none;
        }
        
        .input-with-arabic:hover .arabic-tooltip {
            opacity: 1;
        }
        
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
        }
        
        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 0.75rem;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            transform: translateY(20px);
            transition: transform 0.3s;
        }
        
        .modal-overlay.active .modal-content {
            transform: translateY(0);
        }
    </style>
</head>
<body class="container mx-auto px-4 py-8">
    <div class="header text-center mb-8">
        <h1 class="text-4xl md:text-5xl font-bold mb-2">Reliability Analysis Calculator</h1>
        <p class="text-lg opacity-90">Date: <?php echo date('l, F d, Y h:i A T'); ?></p>
        <div class="mt-4">
            <span class="badge bg-white text-primary me-2">MTTF</span>
            <span class="badge bg-white text-primary me-2">Failure Rate</span>
            <span class="badge bg-white text-primary">Reliability</span>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 animate-fade-in" style="animation-delay: 0.1s;">
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="text-2xl font-semibold mb-0">Input Parameters</h2>
                    <p class="text-muted mb-0">Enter your device data and select a distribution model</p>
                </div>
                <form method="POST" id="reliabilityForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Distribution Model</label>
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="distribution-card card p-3 text-center <?php echo $distribution === 'exponential' ? 'active' : ''; ?>" onclick="selectDistribution('exponential')">
                                        <input type="radio" name="distribution" value="exponential" class="d-none" <?php echo $distribution === 'exponential' ? 'checked' : ''; ?>>
                                        <div class="feature-icon mx-auto">
                                            <i class="fas fa-chart-line"></i>
                                        </div>
                                        <h5 class="mb-1">Exponential</h5>
                                        <small class="text-muted">Constant failure rate</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="distribution-card card p-3 text-center <?php echo $distribution === 'weibull' ? 'active' : ''; ?>" onclick="selectDistribution('weibull')">
                                        <input type="radio" name="distribution" value="weibull" class="d-none" <?php echo $distribution === 'weibull' ? 'checked' : ''; ?>>
                                        <div class="feature-icon mx-auto">
                                            <i class="fas fa-project-diagram"></i>
                                        </div>
                                        <h5 class="mb-1">Weibull</h5>
                                        <small class="text-muted">Flexible failure rate</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="distribution-card card p-3 text-center <?php echo $distribution === 'gamma' ? 'active' : ''; ?>" onclick="selectDistribution('gamma')">
                                        <input type="radio" name="distribution" value="gamma" class="d-none" <?php echo $distribution === 'gamma' ? 'checked' : ''; ?>>
                                        <div class="feature-icon mx-auto">
                                            <i class="fas fa-shapes"></i>
                                        </div>
                                        <h5 class="mb-1">Gamma</h5>
                                        <small class="text-muted">Shape and scale</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="distribution-card card p-3 text-center <?php echo $distribution === 'normal' ? 'active' : ''; ?>" onclick="selectDistribution('normal')">
                                        <input type="radio" name="distribution" value="normal" class="d-none" <?php echo $distribution === 'normal' ? 'checked' : ''; ?>>
                                        <div class="feature-icon mx-auto">
                                            <i class="fas fa-bell"></i>
                                        </div>
                                        <h5 class="mb-1">Normal</h5>
                                        <small class="text-muted">Symmetric failures</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3 input-with-arabic" style="position: relative;">
                                <label class="form-label">Total Operating Hours</label>
                                <input type="number" name="total_hours" class="form-control" step="0.01" value="<?php echo $total_hours; ?>" required>
                                <div class="arabic-tooltip">إجمالي عدد ساعات تشغيل الجهاز</div>
                            </div>
                            <div class="mb-3 input-with-arabic" style="position: relative;">
                                <label class="form-label">Number of Failures</label>
                                <input type="number" name="num_failures" class="form-control" step="0.01" value="<?php echo $num_failures; ?>" required>
                                <div class="arabic-tooltip">عدد مرات تعطل الجهاز خلال فترة التشغيل</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3 input-with-arabic" style="position: relative;">
                            <label class="form-label">Operating Time (hours)</label>
                            <input type="number" name="operating_time" class="form-control" step="0.01" value="<?php echo $operating_time; ?>">
                            <div class="arabic-tooltip">عدد الساعات اليومية للاستخدام (اختياري)</div>
                        </div>
                        <div class="col-md-4 mb-3 input-with-arabic" style="position: relative;">
                            <label class="form-label">Shape Parameter (β)</label>
                            <input type="number" name="shape" class="form-control" step="0.01" value="<?php echo $shape; ?>">
                            <div class="arabic-tooltip">معامل الشكل لتوزيع ويبل/جاما</div>
                        </div>
                        <div class="col-md-4 mb-3 input-with-arabic" style="position: relative;">
                            <label class="form-label">Scale Parameter (η)</label>
                            <input type="number" name="scale" class="form-control" step="0.01" value="<?php echo $scale; ?>">
                            <div class="arabic-tooltip">معامل المقياس لتوزيع ويبل/جاما</div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <button type="submit" name="calculate" class="btn btn-primary">
                            <i class="fas fa-calculator me-2"></i> Calculate Reliability
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="resetForm()">
                            <i class="fas fa-redo me-2"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
            
            <?php if (isset($_POST['calculate']) && $failure_rate !== null): ?>
            <div class="card animate-fade-in" style="animation-delay: 0.2s;">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="text-2xl font-semibold mb-0">Analysis Results</h2>
                    <div>
                        <button class="btn btn-sm btn-outline-primary me-2" onclick="downloadReport()">
                            <i class="fas fa-download me-1"></i> PDF
                        </button>
                        <button class="btn btn-sm btn-outline-success" onclick="copyResults()">
                            <i class="fas fa-copy me-1"></i> Copy
                        </button>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="p-4">
                            <h4 class="mb-3">Key Metrics</h4>
                            <div class="mb-3">
                                <span class="d-block text-muted mb-1">Failure Rate (λ)</span>
                                <span class="result-badge d-inline-block mb-2"><?php echo number_format($failure_rate, 8); ?> failures/hour</span>
                                <small class="text-muted d-block">Mean failures per unit time</small>
                            </div>
                            <div class="mb-3">
                                <span class="d-block text-muted mb-1">Mean Time To Failure</span>
                                <span class="result-badge d-inline-block mb-2"><?php echo number_format($mttf, 2); ?> hours</span>
                                <small class="text-muted d-block">Expected time between failures</small>
                            </div>
                            <div class="mb-3">
                                <span class="d-block text-muted mb-1">Reliability (R(t))</span>
                                <span class="result-badge d-inline-block mb-2"><?php echo number_format($reliability, 6); ?></span>
                                <small class="text-muted d-block">Probability of survival at t = <?php echo $time; ?> hours</small>
                            </div>
                            <?php if ($operating_time > 0): ?>
                            <div class="mb-3">
                                <span class="d-block text-muted mb-1">Estimated Days to Failure</span>
                                <span class="result-badge d-inline-block mb-2"><?php echo number_format($mttf / $operating_time, 2); ?> days</span>
                                <small class="text-muted d-block">Based on <?php echo $operating_time; ?> hours/day operation</small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="p-4">
                            <h4 class="mb-3">Reliability Over Time</h4>
                            <div class="chart-container" style="position: relative; height: 250px;">
                                <canvas id="reliabilityChart"></canvas>
                            </div>
                            <div class="mt-3 text-center">
                                <small class="text-muted">Reliability function for <?php echo ucfirst($distribution); ?> distribution</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-4 border-top">
                    <h4 class="mb-3">Interpretation</h4>
                    <div class="alert alert-light">
                        <?php if ($reliability >= 0.9): ?>
                        <i class="fas fa-check-circle text-success me-2"></i> The system shows <strong>high reliability</strong> (≥90%) at the specified operating time.
                        <?php elseif ($reliability >= 0.7): ?>
                        <i class="fas fa-info-circle text-primary me-2"></i> The system shows <strong>moderate reliability</strong> (70-90%) at the specified operating time.
                        <?php else: ?>
                        <i class="fas fa-exclamation-triangle text-warning me-2"></i> The system shows <strong>low reliability</strong> (<70%) at the specified operating time.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="col-lg-4 animate-fade-in" style="animation-delay: 0.3s;">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="text-2xl font-semibold mb-0">Calculation History</h2>
                    <button class="btn btn-sm btn-outline-danger" onclick="clearHistory()">
                        <i class="fas fa-trash-alt me-1"></i> Clear
                    </button>
                </div>
                <div class="p-4" style="max-height: 400px; overflow-y: auto;">
                    <?php if (!empty($_SESSION['history'])): ?>
                        <div class="list-group">
                            <?php foreach (array_slice($_SESSION['history'], 0, 5) as $index => $entry): ?>
                            <div class="history-item">
                                <div class="d-flex justify-content-between">
                                    <strong><?php echo ucfirst($entry['distribution']); ?> Model</strong>
                                    <small class="text-muted"><?php echo date('H:i', strtotime($entry['time'])); ?></small>
                                </div>
                                <div class="d-flex justify-content-between mt-1">
                                    <span>R(t) = <?php echo number_format($entry['reliability'], 4); ?></span>
                                    <span>MTTF = <?php echo number_format($entry['mttf'], 1); ?>h</span>
                                </div>
                                <button class="btn btn-sm btn-link p-0 mt-1" onclick="loadHistory(<?php echo $index; ?>)">
                                    <small>Load this calculation</small>
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-history fa-2x text-muted mb-3"></i>
                            <p class="text-muted">No calculation history yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="text-2xl font-semibold mb-0">Quick Actions</h2>
                </div>
                <div class="p-4">
                    <button class="btn btn-outline-primary w-100 mb-3" onclick="showExampleData()">
                        <i class="fas fa-lightbulb me-2"></i> Load Example Data
                    </button>
                    <button class="btn btn-outline-secondary w-100" onclick="showHelpModal()">
                        <i class="fas fa-question-circle me-2"></i> Show Help Guide
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Help Modal -->
    <div class="modal-overlay" id="helpModal">
        <div class="modal-content">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="text-2xl font-semibold">Help Guide</h3>
                <button class="btn btn-sm btn-outline-secondary" onclick="hideHelpModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="mb-4">
                <h4 class="font-semibold mb-2">Input Parameters Guide</h4>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Field (English)</th>
                            <th>المعنى (Arabic)</th>
                            <th>Purpose</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Total Operating Hours</td>
                            <td>إجمالي ساعات التشغيل</td>
                            <td>Total time the device has been in operation</td>
                        </tr>
                        <tr>
                            <td>Number of Failures</td>
                            <td>عدد مرات التعطل</td>
                            <td>How many times the device failed during operation</td>
                        </tr>
                        <tr>
                            <td>Operating Time</td>
                            <td>مدة التشغيل</td>
                            <td>Daily usage hours (optional)</td>
                        </tr>
                        <tr>
                            <td>Shape Parameter</td>
                            <td>معامل الشكل</td>
                            <td>For Weibull/Gamma distributions</td>
                        </tr>
                        <tr>
                            <td>Scale Parameter</td>
                            <td>معامل المقياس</td>
                            <td>For Weibull/Gamma distributions</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="mb-4">
                <h4 class="font-semibold mb-2">Distribution Models</h4>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card p-3">
                            <h5>Exponential</h5>
                            <p class="text-muted">Use for constant failure rate scenarios</p>
                            <small><strong>معنى:</strong> يستخدم عندما يكون معدل التعطل ثابتًا بمرور الوقت</small>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card p-3">
                            <h5>Weibull</h5>
                            <p class="text-muted">Use for increasing/decreasing failure rates</p>
                            <small><strong>معنى:</strong> يستخدم عندما يتغير معدل التعطل مع الوقت</small>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card p-3">
                            <h5>Gamma</h5>
                            <p class="text-muted">Use for multiple failure scenarios</p>
                            <small><strong>معنى:</strong> يستخدم لنمذجة الوقت حتى حدوث عدة أعطال</small>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card p-3">
                            <h5>Normal</h5>
                            <p class="text-muted">Use for symmetric failure patterns</p>
                            <small><strong>معنى:</strong> يستخدم عندما تكون الأعطال متماثلة حول متوسط العمر</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-center">
                <button class="btn btn-primary" onclick="hideHelpModal()">
                    <i class="fas fa-check me-2"></i> I Understand
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script>
        // Update distribution card active states
        function selectDistribution(distribution) {
            document.querySelector(`input[name="distribution"][value="${distribution}"]`).checked = true;
            updateDistributionCards();
        }

        function updateDistributionCards() {
            document.querySelectorAll('.distribution-card').forEach(card => {
                card.classList.remove('active');
            });
            const selected = document.querySelector('input[name="distribution"]:checked').value;
            document.querySelector(`.distribution-card input[value="${selected}"]`).parentElement.classList.add('active');
        }

        // Reset form
        function resetForm() {
            document.querySelector('#reliabilityForm').reset();
            updateDistributionCards();
            showAlert('Form reset successfully!', 'info');
        }

        // Copy results to clipboard
        function copyResults() {
            const results = `Reliability Analysis Results\n` +
                           `Distribution: <?php echo ucfirst($distribution); ?>\n` +
                           `Failure Rate: <?php echo number_format($failure_rate, 8); ?> failures/hour\n` +
                           `MTTF: <?php echo number_format($mttf, 2); ?> hours\n` +
                           `Reliability: <?php echo number_format($reliability, 6); ?> at t=<?php echo $time; ?> hours`;
            
            navigator.clipboard.writeText(results).then(() => {
                showAlert('Results copied to clipboard!', 'success');
            });
        }

        // Download report as PDF
        function downloadReport() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.setFontSize(20);
            doc.setTextColor(67, 97, 238);
            doc.text('Reliability Analysis Report', 105, 20, { align: 'center' });
            
            doc.setFontSize(12);
            doc.setTextColor(0, 0, 0);
            doc.text(`Date: ${new Date().toLocaleString()}`, 14, 30);
            doc.text(`Distribution: <?php echo ucfirst($distribution); ?>`, 14, 37);
            
            doc.setFontSize(14);
            doc.text('Key Metrics', 14, 50);
            
            doc.setFontSize(12);
            doc.text(`Failure Rate (λ): <?php echo number_format($failure_rate, 8); ?> failures/hour`, 20, 60);
            doc.text(`Mean Time To Failure: <?php echo number_format($mttf, 2); ?> hours`, 20, 67);
            doc.text(`Reliability (R(t)): <?php echo number_format($reliability, 6); ?> at t=<?php echo $time; ?> hours`, 20, 74);
            
            <?php if ($operating_time > 0): ?>
            doc.text(`Estimated Days to Failure: <?php echo number_format($mttf / $operating_time, 2); ?> days`, 20, 81);
            <?php endif; ?>
            
            doc.setFontSize(14);
            doc.text('Interpretation', 14, 95);
            doc.setFontSize(12);
            
            <?php if ($reliability >= 0.9): ?>
            doc.text('The system shows high reliability (≥90%) at the specified', 20, 105);
            doc.text('operating time, indicating robust performance.', 20, 112);
            <?php elseif ($reliability >= 0.7): ?>
            doc.text('The system shows moderate reliability (70-90%) at the specified', 20, 105);
            doc.text('operating time. Consider preventive maintenance.', 20, 112);
            <?php else: ?>
            doc.text('The system shows low reliability (<70%) at the specified', 20, 105);
            doc.text('operating time. Immediate review recommended.', 20, 112);
            <?php endif; ?>
            
            doc.save('reliability_report.pdf');
        }

        // Load history item
        function loadHistory(index) {
            const history = <?php echo json_encode($_SESSION['history'] ?? []); ?>;
            if (history[index]) {
                const item = history[index];
                
                document.querySelector(`input[name="distribution"][value="${item.distribution}"]`).checked = true;
                document.querySelector('input[name="total_hours"]').value = item.total_hours || '';
                document.querySelector('input[name="num_failures"]').value = item.num_failures || '';
                document.querySelector('input[name="operating_time"]').value = item.time_input || '';
                document.querySelector('input[name="shape"]').value = item.shape || '';
                document.querySelector('input[name="scale"]').value = item.scale || '';
                
                updateDistributionCards();
                showAlert('History item loaded. Click "Calculate" to see results.', 'info');
            }
        }

        // Clear history
        function clearHistory() {
            if (confirm('Are you sure you want to clear all calculation history?')) {
                fetch('?clear_history=1')
                    .then(() => {
                        window.location.reload();
                        showAlert('History cleared successfully!', 'success');
                    });
            }
        }

        // Show example data
        function showExampleData() {
            document.querySelector('input[name="distribution"][value="weibull"]').checked = true;
            document.querySelector('input[name="total_hours"]').value = '5000';
            document.querySelector('input[name="num_failures"]').value = '12';
            document.querySelector('input[name="operating_time"]').value = '8';
            document.querySelector('input[name="shape"]').value = '1.5';
            document.querySelector('input[name="scale"]').value = '420';
            
            updateDistributionCards();
            showAlert('Example data loaded. Click "Calculate" to see results.', 'info');
        }

        // Show help modal
        function showHelpModal() {
            document.getElementById('helpModal').classList.add('active');
        }

        // Hide help modal
        function hideHelpModal() {
            document.getElementById('helpModal').classList.remove('active');
        }

        // Show alert message
        function showAlert(message, type = 'info') {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type} fixed-top mx-auto mt-3`;
            alert.style.width = 'fit-content';
            alert.style.maxWidth = '90%';
            alert.style.zIndex = '1100';
            alert.style.transition = 'opacity 0.5s';
            alert.innerHTML = message;
            
            document.body.appendChild(alert);
            
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }, 3000);
        }

        // Initialize Chart.js for Reliability Over Time
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (isset($_POST['calculate']) && $failure_rate !== null): ?>
            const ctx = document.getElementById('reliabilityChart').getContext('2d');
            const timePoints = [];
            const reliabilityValues = [];
            const maxTime = <?php echo $time * 2; ?>;
            const step = maxTime / 50;
            
            for (let t = 0; t <= maxTime; t += step) {
                timePoints.push(t.toFixed(1));
                let r;
                <?php if ($distribution === 'exponential'): ?>
                    r = Math.exp(-<?php echo $failure_rate; ?> * t);
                <?php elseif ($distribution === 'weibull' && $shape > 0 && $scale > 0): ?>
                    r = Math.exp(-Math.pow(t / <?php echo $scale; ?>, <?php echo $shape; ?>));
                <?php elseif ($distribution === 'gamma' && $shape > 0 && $scale > 0): ?>
                    r = 1 - (t > 0 && <?php echo $shape; ?> > 0 ? 1 - Math.exp(-t/<?php echo $scale; ?>) * Math.pow(t/<?php echo $scale; ?>, <?php echo $shape - 1; ?>) / Math.exp(lgamma(<?php echo $shape; ?>)) : 0);
                <?php elseif ($distribution === 'normal' && $mttf > 0 && $scale > 0): ?>
                    r = 1 - (1 + erf((t - <?php echo $mttf; ?>) / (<?php echo $scale; ?> * Math.sqrt(2)))) / 2;
                <?php else: ?>
                    r = Math.exp(-<?php echo $failure_rate; ?> * t);
                <?php endif; ?>
                reliabilityValues.push(r.toFixed(4));
            }

            // Approximation of lgamma for gamma distribution
            function lgamma(x) {
                if (x <= 0) return NaN;
                const p = [
                    0.99999999999980993, 676.5203681218851, -1259.1392167224028,
                    771.32342877765313, -176.61502916214059, 12.507343278686905,
                    -0.13857109526572012, 9.9843695780195716e-6, 1.5056327351493116e-7
                ];
                let y = x;
                let tmp = x + 5.5;
                tmp -= (x + 0.5) * Math.log(tmp);
                let ser = 1.000000000190015;
                for (let j = 0; j <= 8; j++) ser += p[j] / ++y;
                return -tmp + Math.log(2.5066282746310005 * ser / x);
            }

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: timePoints,
                    datasets: [{
                        label: 'Reliability R(t)',
                        data: reliabilityValues,
                        borderColor: 'rgba(67, 97, 238, 1)',
                        backgroundColor: 'rgba(67, 97, 238, 0.2)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            title: { display: true, text: 'Time (hours)' },
                            grid: { display: false }
                        },
                        y: {
                            title: { display: true, text: 'Reliability' },
                            beginAtZero: true,
                            max: 1,
                            grid: { color: 'rgba(0, 0, 0, 0.05)' }
                        }
                    },
                    plugins: {
                        legend: { position: 'top' },
                        tooltip: { mode: 'index', intersect: false }
                    }
                }
            });
            <?php endif; ?>

            // Initialize distribution cards on page load
            updateDistributionCards();
        });
    </script>
</body>
</html>