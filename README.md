# Reliability Analysis Tool

## Overview
The *Reliability Analysis Tool* is a web-based application designed to perform reliability analysis for devices or systems. It calculates key metrics such as Failure Rate, Mean Time To Failure (MTTF), and Reliability \( R(t) \) using statistical distributions: Exponential, Gamma, Normal, and Weibull. Built with PHP, Bootstrap 5, Tailwind CSS, and Chart.js, it provides an intuitive interface with features like calculation history, PDF reports, and reliability visualization.

## Algorithm Details
The tool employs reliability theory to model system performance. Below are the key calculations and supported distributions:

### Key Metrics
- **Failure Rate (\( \lambda \))**:  
  \[
  \lambda = \frac{\text{Number of Failures}}{\text{Total Operating Hours}}
  \]
  Represents the frequency of failures per hour.

- **Mean Time To Failure (MTTF)**:  
  \[
  \text{MTTF} = \frac{\text{Total Operating Hours}}{\text{Number of Failures}}
  \]
  Indicates the average time between failures.

- **Reliability (\( R(t) \))**:  
  The probability that a system survives until time \( t \), calculated based on the selected distribution.

### Supported Distributions
1. **Exponential Distribution**:  
   Assumes a constant failure rate.  
   \[
   R(t) = e^{-\lambda t}
   \]

2. **Weibull Distribution**:  
   Models varying failure rates using shape (\( \beta \)) and scale (\( \eta \)) parameters.  
   \[
   R(t) = e^{-\left(\frac{t}{\eta}\right)^{\beta}}
   \]

3. **Gamma Distribution**:  
   Models time to multiple failures with shape (\( k \)) and scale (\( \theta \)) parameters.  
   \[
   R(t) = 1 - \int_{0}^{t/\theta} \frac{x^{k-1} e^{-x}}{\Gamma(k)} \, dx
   \]
   (Approximated in PHP due to lack of native incomplete gamma function.)

4. **Normal Distribution**:  
   Models symmetric failure patterns with mean (\( \mu = \text{MTTF} \)) and standard deviation (\( \sigma \)).  
   \[
   R(t) = 1 - \Phi\left(\frac{t - \mu}{\sigma}\right), \quad \Phi(z) = \frac{1 + \text{erf}(z/\sqrt{2})}{2}
   \]
   (Error function approximated in PHP.)

### Additional Calculations
- **Estimated Days to Failure**: If daily operating time is provided, calculates days until failure:  
  \[
  \text{Days to Failure} = \frac{\text{MTTF}}{\text{Daily Operating Hours}}
  \]

## Features
- **Distribution Selection**: Choose from Exponential, Gamma, Normal, or Weibull models.
- **Input Parameters**: Enter total hours, failures, operating time, and distribution parameters (shape, scale).
- **Results Visualization**: Displays \( R(t) \) over time using Chart.js.
- **Calculation History**: Stores up to 10 recent calculations in session storage.
- **PDF Export**: Generates a downloadable report with results and interpretation.
- **Bilingual Support**: Includes Arabic tooltips for accessibility.

## Usage Instructions
1. **Setup**:
   - Place `index.php` and `calculator.php` in your web server directory (e.g., Laragon `www` folder).
   - Ensure PHP is enabled and dependencies (Bootstrap, Tailwind CSS, Chart.js, jsPDF) are accessible via CDN.

2. **Access**:
   - Navigate to `http://localhost/ReliabilityAnalysisTool/index.php` in your browser.

3. **Input Data**:
   - Select a distribution model.
   - Enter total operating hours and number of failures (required).
   - Optionally provide daily operating time, shape, and scale parameters.
   - Click "Calculate Reliability" to view results.

4. **Explore Features**:
   - View the reliability chart under "Analysis Results".
   - Download a PDF report or copy results to the clipboard.
   - Use "Calculation History" to revisit past analyses.
   - Click "Load Example Data" for a sample calculation (Weibull: 5000 hours, 12 failures, shape=1.5, scale=420).

## Limitations
- **Approximations**: Gamma and Normal distributions use simplified approximations for the incomplete gamma and error functions due to PHP/JavaScript limitations.
- **Precision**: For high-precision applications, consider using a backend with statistical libraries (e.g., Python with SciPy).
- **Chart**: Visualization is simplified; for complex analyses, use specialized software.
- **Session Storage**: Calculation history resets when the session ends.

## Dependencies
- PHP (for backend calculations)
- Bootstrap 5 (UI framework)
- Tailwind CSS (styling)
- Chart.js (visualization)
- jsPDF (PDF generation)
- Font Awesome (icons)

## License
This project is for educational purposes. Use and modify as needed, but no warranty is provided.

---
*Generated on Friday, May 16, 2025, at 04:46 PM EEST.*