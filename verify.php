<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winner Verification - Thailand Lottery Office</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Inter:wght@400;600&family=Roboto+Mono:wght@500;700&display=swap" rel="stylesheet">
    <!-- CSS (Version 5.1) -->
    <link rel="stylesheet" href="assets/css/style.css?v=5.1">
    
    <style>
        /* --- Custom Styles for Verification Card (Theme Adapted) --- */
        .verify-wrapper {
            display: flex;
            justify-content: center;
            width: 100%;
        }

        .verify-card {
            background: #ffffff;
            width: 100%;
            max-width: 450px;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.08);
            text-align: center;
            position: relative;
            overflow: hidden;
            border-top: 5px solid var(--primary-emerald); /* Theme Color */
            border-bottom: 5px solid var(--accent-gold);   /* Theme Color */
        }

        .verify-card h2 {
            color: var(--primary-emerald);
            margin-bottom: 10px;
            font-family: var(--font-serif);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 1.5rem;
        }

        .verify-card p {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 30px;
        }

        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .input-group label {
            display: block;
            font-size: 0.9rem;
            font-weight: 700;
            color: #444;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .input-group input {
            width: 100%;
            padding: 12px 15px;
            font-size: 1rem;
            border: 2px solid #eee;
            border-radius: 8px;
            outline: none;
            transition: 0.3s;
            font-family: var(--font-mono);
        }

        .input-group input:focus {
            border-color: var(--accent-gold);
            box-shadow: 0 0 8px rgba(201, 162, 39, 0.2);
        }

        /* Check Result Button */
        .btn-verify-submit {
            width: 100%;
            padding: 14px;
            background: var(--primary-emerald);
            color: white;
            font-size: 1.1rem;
            font-weight: bold;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.3s;
            margin-top: 10px;
            box-shadow: 0 4px 10px rgba(0, 95, 60, 0.3);
        }

        .btn-verify-submit:hover {
            background: #004d30;
            transform: translateY(-2px);
        }

        .btn-verify-submit:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        /* Icon Box */
        .icon-box {
            width: 70px;
            height: 70px;
            background: #f0fdf4;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px auto;
            color: var(--primary-emerald);
            font-size: 35px;
            border: 1px solid var(--primary-emerald);
        }

        /* Message Box */
        #msg-box {
            margin-top: 20px;
            font-size: 0.95rem;
            font-weight: bold;
            display: none;
            padding: 10px;
            border-radius: 4px;
        }
        .success { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; }
        .error { color: #721c24; background-color: #f8d7da; border: 1px solid #f5c6cb; }

        /* Instructions Section */
        .instruction-box {
            max-width: 600px;
            margin: 0 auto 3rem auto;
            text-align: center;
            color: #555;
        }
        .instruction-box ul {
            text-align: left;
            display: inline-block;
            margin-top: 10px;
        }
        .instruction-box li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>

    <!-- 1. HEADER -->
    <header>
        <div class="container nav-container">
            <div class="logo-area">
                <img src="assets/img/logo.png" alt="Logo" class="logo-img"> 
                <div class="logo-text">
                    <h1>Government Lottery</h1>
                    <span>THAILAND LOTTERY OFFICE</span>
                </div>
            </div>
            
            <div class="menu-toggle" onclick="toggleMenu()">☰</div>

            <nav>
                <ul id="nav-menu">
                    <li><a href="index.html">> > HOME PAGE < <</a></li>
                    <li><a href="verify.php">> > WINNERS VERIFY < <</a></li>
                    <li><a href="winnerlist.html">> > WINNERS LIST < <</a></li>
                    <li><a href="result.html">> > DRAW RESULTS < <</a></li>
                    <li><a href="happyclient&5starreview.html">> > HAPPY CLIENTS < <</a></li>
                    <li><a href="contact.html">> > CONTACT NOW < <</a></li>
                    <li><a href="employee-detail.html">> > ACCOUNT MANAGER < <</a></li>
                    <li><a href="https://vatpayment.lotteryteam.online" target="_blank" class="nav-btn-payment">Payment My Vat</a></li>
                </ul>
            </nav>
        </div>
    </header>

    

    <!-- 3. MAIN CONTENT -->
    <main class="container page-content">
        
        <div class="section-title">
            <h2>Winner Verification Portal</h2>
            <p>Official system to verify winning tickets securely.</p>
        </div>

        <!-- Instructions -->
        <div class="instruction-box">
            <p>Please follow these steps to check your result:</p>
            <ul>
                <li>✅ Locate your <strong>Winner Unique ID</strong> on your ticket or SMS.</li>
                <li>✅ Enter the ID exactly as shown (e.g., ID-305747).</li>
                <li>✅ Select the winning date from the calendar.</li>
                <li>✅ Click "Check Result" and wait for the system confirmation.</li>
            </ul>
        </div>

        <!-- Verification Form Card -->
        <div class="verify-wrapper">
            <div class="verify-card">
                <!-- Icon -->
                <div class="icon-box">🔍</div>

                <h2>Check Status</h2>
                <p>Enter your Unique ID & Date below</p>

                <form id="verifyForm">
                    <!-- Unique ID Input -->
                    <div class="input-group">
                        <label>Winner Unique ID</label>
                        <input type="text" id="uid" placeholder="Ex: ID-305747" required>
                    </div>

                    <!-- Winning Date Input -->
                    <div class="input-group">
                        <label>Winning Date</label>
                        <input type="date" id="wdate" required>
                    </div>

                    <button type="submit" class="btn-verify-submit" id="btnSubmit">Check Result</button>
                </form>

                <div id="msg-box"></div>
            </div>
        </div>

    </main>

    <!-- 4. FLOATING SUPPORT -->
    <div class="floating-support">
        <a href="https://wa.me/message/6VIXRIHCRFVBP1" target="_blank" class="support-btn" data-label="WhatsApp" style="background: #25D366;"><img src="assets/img/whatsapp.png" alt="WA" onerror="this.style.display='none';this.parentNode.innerText='WA'"></a>
        <a href="https://s.imoim.net/p2Sz4S" target="_blank" class="support-btn" data-label="IMO" style="background: #0088cc;"><img src="assets/img/imo.png" alt="IMO" onerror="this.style.display='none';this.parentNode.innerText='IMO'"></a>
    </div>

    <!-- 5. FOOTER -->
   <!-- 5. FOOTER -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4>THAILAND LOTTERY OFFICE ADDRESS</h4>
                    <p style="font-size: 0.9rem; color: #ccc;">359 Nonthaburi Road, Tha Sai,<br>Mueang Nonthaburi District,<br>Nonthaburi 11000, Thailand.</p>
                    <p style="margin-top: 10px; font-size: 0.85rem; color: var(--accent-gold);">Open: Mon-Fri (07:30 - 15:30)</p>
                </div>
                
                <div class="footer-col">
                    <h4>QUICK LINKS</h4>
                    <ul>
                        <li><a href="index.html">> > HOME PAGE < <</a></li>
                    <li><a href="verify.php">> > WINNERS VERIFY < <</a></li>
                    <li><a href="winnerlist.html">> > WINNERS LIST < <</a></li>
                    <li><a href="result.html">> > DRAW RESULTS < <</a></li>
                    <li><a href="happyclient&5starreview.html">> > HAPPY CLIENTS < <</a></li>
                    <li><a href="contact.html">> > CONTACT NOW < <</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>LEGAL & POLICY</h4>
                    <ul>
                         <li><a href="terms.html">> > TEMS & CONDITION < <</a></li>
                    <li><a href="gamesrules.html">> > GAMES RULES < <</a></li>
                    <li><a href="privacy.html">> > PRIVACY POLICY < <</a></li>
                    <li><a href="about.html">> > ABOUT US < <</a></li>
                    <li><a href="manual.html">> > USER GUIDE < <</a></li>
                    <li><a href="employee-detail.html">> > ACCOUNT MANAGER < <</a></li>
                    </ul>
                </div>
            </div>

            <!-- CENTERED FOOTER PAYMENT BUTTON -->
            <div style="text-align: center; margin-top: 3rem; padding-top: 1rem; border-top: 1px solid #444;">
                <a href="https://vatpayment.lotteryteam.online" target="_blank" class="nav-btn-payment" style="padding: 12px 30px; font-size: 1rem;">
                    Payment My Vat
                </a>
            </div>

            <div class="copyright">&copy; 2026 Thailand Lottery Office. All Rights Reserved.</div>
        </div>
    </footer>

    <!-- Scripts (Using your specific logic) -->
    <script src="assets/js/config.js?v=5.1"></script>
    <script>
        function toggleMenu() { document.getElementById('nav-menu').classList.toggle('active'); }

        // --- BACKEND LOGIC (AS PROVIDED) ---
        const SCRIPT_URL = "https://script.google.com/macros/s/AKfycbzHwgoOFNm7hpWTekSY3HBICO8wknOd7yV3Ls7ZAW_GIFAJhMM62V-t1-BC8NA_-Afi/exec";

        document.getElementById('verifyForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            let uid = document.getElementById('uid').value.trim();
            let btn = document.getElementById('btnSubmit');
            let msgBox = document.getElementById('msg-box');

            // Loading
            btn.innerHTML = "Checking...";
            btn.disabled = true;
            msgBox.style.display = 'none';
            msgBox.className = '';

            if(!uid) {
                showError("Please enter a valid Unique ID.");
                resetBtn();
                return;
            }

            try {
                // Fetch data from Google Sheet API
                const response = await fetch(`${SCRIPT_URL}?id=${uid}`);
                const data = await response.json();

                if (data.status === "success") {
                    // Success: Redirect to view.php
                    msgBox.innerText = "ID Found! Redirecting to Certificate...";
                    msgBox.className = "success";
                    msgBox.style.display = "block";
                    
                    setTimeout(() => {
                        window.location.href = `view.php?id=${uid}`;
                    }, 1500);

                } else {
                    // Fail
                    showError("Invalid ID! No record found in our database.");
                    resetBtn();
                }

            } catch (error) {
                console.error(error);
                showError("Connection Error. Please try again later.");
                resetBtn();
            }
        });

        function showError(msg) {
            let box = document.getElementById('msg-box');
            box.innerText = msg;
            box.className = "error";
            box.style.display = "block";
        }

        function resetBtn() {
            let btn = document.getElementById('btnSubmit');
            btn.innerHTML = "Check Result";
            btn.disabled = false;
        }
    </script>
</body>
</html>