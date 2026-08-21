#!/usr/bin/env python3
import http.server
import socketserver
import urllib.parse
import sqlite3
import re
import os
import http.cookies
import uuid
import json

PORT = 8000
DB_FILE = "/home/x/Documents/zamstay.sqlite"
SESSIONS = {}

def get_db():
    conn = sqlite3.connect(DB_FILE)
    conn.row_factory = sqlite3.Row
    return conn

class ZAMSTAYHandler(http.server.SimpleHTTPRequestHandler):
    def get_session(self):
        cookie_header = self.headers.get('Cookie')
        sid = None
        if cookie_header:
            cookie = http.cookies.SimpleCookie(cookie_header)
            if 'ZAMSTAYSESSID' in cookie:
                sid = cookie['ZAMSTAYSESSID'].value
        if not sid or sid not in SESSIONS:
            sid = str(uuid.uuid4())
            SESSIONS[sid] = {}
        return sid, SESSIONS[sid]

    def send_session_cookie(self, sid):
        cookie = http.cookies.SimpleCookie()
        cookie['ZAMSTAYSESSID'] = sid
        cookie['ZAMSTAYSESSID']['path'] = '/'
        for key, morsel in cookie.items():
            self.send_header('Set-Cookie', morsel.OutputString())

    def render_header(self, title="ZAMSTAY - Boarding House Platform"):
        return f'''<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{title}</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>'''

    def render_navbar(self, session_user, current_page):
        user_html = ''
        if session_user:
            user_html = f'''
            <div class="user-badge">
                <span style="font-weight:600; font-size:0.9rem;">{session_user["full_name"]}</span>
                <span class="role-tag role-{session_user["role"]}">{session_user["role"].upper()}</span>
            </div>
            <a href="/logout.php" class="btn btn-danger btn-sm">Logout</a>
            '''
        else:
            user_html = '''
            <a href="/login.php" class="btn btn-secondary btn-sm">Log In</a>
            <a href="/register.php" class="btn btn-primary btn-sm">Register</a>
            '''

        add_listing_nav = ''
        if session_user and session_user.get('role') == 'owner':
            add_listing_nav = f'<li><a href="/add_house.php" class="nav-link {"active" if current_page == "add_house.php" else ""}">+ Add Listing</a></li>'

        dashboard_nav = ''
        if session_user:
            dashboard_nav = f'<li><a href="/dashboard.php" class="nav-link {"active" if current_page == "dashboard.php" else ""}">Dashboard</a></li>'

        return f'''
<nav class="navbar">
    <div class="nav-container">
        <a href="/index.php" class="logo">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--accent-emerald);">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            ZAMSTAY <span class="logo-badge">ZAMBIA</span>
        </a>

        <ul class="nav-links">
            <li><a href="/index.php" class="nav-link {"active" if current_page == "index.php" else ""}">Home</a></li>
            <li><a href="/houses.php" class="nav-link {"active" if current_page == "houses.php" else ""}">Find Boarding Houses</a></li>
            {add_listing_nav}
            {dashboard_nav}
        </ul>

        <div style="display: flex; align-items: center; gap: 1rem;">
            {user_html}
        </div>
    </div>
</nav>
'''

    def render_footer(self):
        return '''
<footer class="footer">
    <div class="footer-container">
        <div class="footer-col">
            <div class="logo" style="margin-bottom: 0.75rem;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--accent-emerald);">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                </svg>
                ZAMSTAY
            </div>
            <p style="color: var(--text-muted); font-size: 0.88rem;">Zambia's premier student accommodation marketplace. Find safe, verified, and affordable boarding houses near top universities.</p>
        </div>
        <div class="footer-col">
            <h4>Universities</h4>
            <ul class="footer-links">
                <li><a href="/houses.php?university=UNZA">UNZA Lusaka</a></li>
                <li><a href="/houses.php?university=CBU">CBU Kitwe</a></li>
                <li><a href="/houses.php?university=Mulungushi">Mulungushi Kabwe</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Quick Links</h4>
            <ul class="footer-links">
                <li><a href="/houses.php">Search Hostels</a></li>
                <li><a href="/login.php">Student Sign In</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Trust & Safety</h4>
            <ul class="footer-links">
                <li><span style="color: var(--accent-emerald);">✓ Verified Landlords</span></li>
                <li><span style="color: var(--accent-amber);">✓ Solar Backup Track</span></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2026 ZAMSTAY Accommodation Platform.</p>
    </div>
</footer>
<script src="/assets/app.js"></script>
</body>
</html>
'''

    def do_GET(self):
        parsed = urllib.parse.urlparse(self.path)
        path = parsed.path
        if path == '/' or path == '':
            path = '/index.php'
        
        query_params = urllib.parse.parse_qs(parsed.query)

        # Serve static assets directly
        if path.startswith('/assets/'):
            return super().do_GET()

        sid, session = self.get_session()
        session_user = session.get('user')

        self.send_response(200)
        self.send_header('Content-Type', 'text/html; charset=utf-8')
        self.send_session_cookie(sid)
        self.end_headers()

        conn = get_db()
        cursor = conn.cursor()

        flash_msg = session.pop('flash_msg', None)
        flash_err = session.pop('flash_err', None)
        flash_html = ''
        if flash_msg:
            flash_html += f'<div class="alert alert-success">{flash_msg}</div>'
        if flash_err:
            flash_html += f'<div class="alert alert-error">{flash_err}</div>'

        if path == '/index.php':
            cursor.execute("SELECT h.*, u.full_name as owner_name, u.is_verified as owner_verified FROM boarding_houses h JOIN users u ON h.owner_id = u.id WHERE h.status = 'approved' ORDER BY h.is_featured DESC LIMIT 6")
            houses = cursor.fetchall()
            
            cards_html = ''
            for h in houses:
                cards_html += f'''
                <div class="card house-card-item">
                    <div class="card-img-wrapper">
                        <div style="width:100%; height:100%; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); display:flex; align-items:center; justify-content:center; position:relative;">
                            <svg width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="rgba(16, 185, 129, 0.4)" stroke-width="1.5"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                            <span style="position:absolute; top:0.75rem; left:0.75rem; background:rgba(0,0,0,0.6); font-size:0.75rem; padding:0.2rem 0.5rem; border-radius:4px;">{h["distance_to_campus"]}</span>
                        </div>
                        <div class="card-price-tag">K{h["price_per_month"]:,.0f} <span style="font-size:0.75rem; color:var(--text-secondary);">/ mo</span></div>
                    </div>
                    <div class="card-body">
                        <div class="card-university">🎓 {h["university"]}</div>
                        <h3 class="card-title"><a href="/house_details.php?id={h["id"]}">{h["title"]}</a></h3>
                        <p class="card-address">📍 {h["location_address"]}</p>
                    </div>
                    <div class="card-footer">
                        <div style="font-size: 0.8rem; color: var(--text-secondary);">Owner: {h["owner_name"]}</div>
                        <a href="/house_details.php?id={h["id"]}" class="btn btn-primary btn-sm">Inspect House</a>
                    </div>
                </div>
                '''

            html = self.render_header("ZAMSTAY | Safe & Verified Student Boarding Houses") + self.render_navbar(session_user, "index.php") + f'''
            <main class="main-content">
                {flash_html}
                <section class="hero">
                    <span class="role-tag role-student" style="font-size: 0.85rem; padding: 0.4rem 1rem; margin-bottom: 1.25rem; display: inline-block;">🇿🇲 Official Student Accommodation Platform</span>
                    <h1 class="hero-title">Find Safe Boarding Houses in <span class="hero-highlight">Zambia</span></h1>
                    <p class="hero-subtitle">Trusted student accommodation near UNZA, CBU, Mulungushi, LMMU & Apex. Solar power ready with verified student ratings.</p>
                    
                    <form action="/houses.php" method="GET" class="search-box">
                        <div class="form-group">
                            <label class="form-label">University / Campus</label>
                            <select name="university" class="form-select">
                                <option value="">All Zambian Universities</option>
                                <option value="UNZA">UNZA - Great East & Ridgway</option>
                                <option value="CBU">Copperbelt University (CBU)</option>
                                <option value="Mulungushi">Mulungushi University</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Max Price (ZMW)</label>
                            <select name="max_price" class="form-select">
                                <option value="">Any Budget</option>
                                <option value="2000">Under K2,000</option>
                                <option value="3000">Under K3,000</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" style="height: 48px;">Search</button>
                    </form>
                </section>
                <h2 style="font-size: 1.8rem; font-weight: 800; margin-bottom: 1.5rem;">Featured Boarding Houses</h2>
                <div class="grid">{cards_html}</div>
            </main>
            ''' + self.render_footer()

        elif path == '/houses.php':
            uni = query_params.get('university', [''])[0]
            max_p = query_params.get('max_price', [''])[0]
            
            sql = "SELECT h.*, u.full_name as owner_name FROM boarding_houses h JOIN users u ON h.owner_id = u.id WHERE h.status = 'approved'"
            params = []
            if uni:
                sql += " AND h.university LIKE ?"
                params.append(f'%{uni}%')
            if max_p:
                sql += " AND h.price_per_month <= ?"
                params.append(float(max_p))
            
            cursor.execute(sql, params)
            houses = cursor.fetchall()

            cards_html = ''
            for h in houses:
                cards_html += f'''
                <div class="card house-card-item">
                    <div class="card-img-wrapper">
                        <div style="width:100%; height:100%; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); display:flex; align-items:center; justify-content:center; position:relative;">
                            <svg width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="rgba(16, 185, 129, 0.4)" stroke-width="1.5"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                        </div>
                        <div class="card-price-tag">K{h["price_per_month"]:,.0f} / mo</div>
                    </div>
                    <div class="card-body">
                        <div class="card-university">🎓 {h["university"]}</div>
                        <h3 class="card-title"><a href="/house_details.php?id={h["id"]}">{h["title"]}</a></h3>
                        <p class="card-address">📍 {h["location_address"]}</p>
                    </div>
                    <div class="card-footer">
                        <span style="font-size: 0.8rem; color: var(--text-secondary);">{h["owner_name"]}</span>
                        <a href="/house_details.php?id={h["id"]}" class="btn btn-primary btn-sm">Inspect House</a>
                    </div>
                </div>
                '''

            html = self.render_header("Explore Houses - ZAMSTAY") + self.render_navbar(session_user, "houses.php") + f'''
            <main class="main-content">
                {flash_html}
                <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 1.5rem;">Explore Boarding Houses</h1>
                <div style="display: grid; grid-template-columns: 260px 1fr; gap: 2rem;">
                    <aside class="card" style="padding: 1.5rem; height: fit-content;">
                        <h3 style="margin-bottom: 1rem;">Filter Search</h3>
                        <form action="/houses.php" method="GET" style="display:flex; flex-direction:column; gap:1rem;">
                            <div class="form-group">
                                <label class="form-label">University</label>
                                <select name="university" class="form-select">
                                    <option value="">All Universities</option>
                                    <option value="UNZA" {"selected" if uni=="UNZA" else ""}>UNZA</option>
                                    <option value="CBU" {"selected" if uni=="CBU" else ""}>CBU</option>
                                    <option value="Mulungushi" {"selected" if uni=="Mulungushi" else ""}>Mulungushi</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                        </form>
                    </aside>
                    <div><div class="grid">{cards_html}</div></div>
                </div>
            </main>
            ''' + self.render_footer()

        elif path == '/house_details.php':
            hid = query_params.get('id', ['0'])[0]
            cursor.execute("SELECT h.*, u.full_name as owner_name, u.email as owner_email, u.phone as owner_phone, u.is_verified as owner_verified FROM boarding_houses h JOIN users u ON h.owner_id = u.id WHERE h.id = ?", (hid,))
            house = cursor.fetchone()
            
            if not house:
                html = self.render_header("Not Found") + self.render_navbar(session_user, "") + '<main class="main-content"><div class="alert alert-error">Boarding House Not Found</div></main>' + self.render_footer()
            else:
                cursor.execute("SELECT r.*, u.full_name as student_name FROM reviews r JOIN users u ON r.student_id = u.id WHERE r.house_id = ? AND r.status='published'", (hid,))
                reviews = cursor.fetchall()
                
                rev_html = ''
                for r in reviews:
                    rev_html += f'''
                    <div style="background:var(--bg-input); padding:1rem; border-radius:var(--radius-md); margin-bottom:0.75rem;">
                        <strong>{r["student_name"]}</strong> <span style="color:var(--accent-amber);">★ {r["rating"]}/5</span>
                        <p style="color:var(--text-secondary); font-size:0.9rem; margin-top:0.25rem;">{r["comment"]}</p>
                    </div>
                    '''

                html = self.render_header(house['title']) + self.render_navbar(session_user, "") + f'''
                <main class="main-content">
                    {flash_html}
                    <div style="display:grid; grid-template-columns: 2fr 1fr; gap:2rem;">
                        <div>
                            <div style="height:350px; background:linear-gradient(135deg, #1e293b, #0f172a); border-radius:var(--radius-lg); display:flex; align-items:center; justify-content:center; margin-bottom:1.5rem;">
                                <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="rgba(16,185,129,0.5)"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                            </div>
                            <h1 style="font-size:2rem; font-weight:800;">{house["title"]}</h1>
                            <p style="color:var(--accent-amber); font-weight:600; margin-bottom:1rem;">🎓 {house["university"]} • 📍 {house["location_address"]}</p>
                            <div class="card" style="padding:1.5rem; margin-bottom:1.5rem;">
                                <h3>Description</h3>
                                <p style="color:var(--text-secondary); margin-top:0.5rem;">{house["description"]}</p>
                            </div>
                            <div class="card" style="padding:1.5rem;">
                                <h3>Student Reviews</h3>
                                <div style="margin-top:1rem;">{rev_html or "<p style='color:var(--text-muted);'>No reviews yet.</p>"}</div>
                            </div>
                        </div>
                        <aside>
                            <div class="card" style="padding:1.5rem; position:sticky; top:90px;">
                                <div style="font-size:2.2rem; font-weight:800; color:var(--accent-emerald);">K{house["price_per_month"]:,.0f}<span style="font-size:0.9rem; color:var(--text-secondary);">/mo</span></div>
                                <div style="margin:1rem 0; font-size:0.9rem; color:var(--text-secondary);">
                                    Owner: <strong>{house["owner_name"]}</strong><br>
                                    Phone: <strong>{house["owner_phone"]}</strong>
                                </div>
                                <form action="/house_details.php?id={house["id"]}" method="POST">
                                    <input type="hidden" name="action_type" value="request_booking">
                                    <div class="form-group" style="margin-bottom:1rem;">
                                        <label class="form-label">Move-In Date</label>
                                        <input type="date" name="move_in_date" class="form-input" value="2026-09-01">
                                    </div>
                                    <button type="submit" class="btn btn-primary" style="width:100%;">Request Booking</button>
                                </form>
                            </div>
                        </aside>
                    </div>
                </main>
                ''' + self.render_footer()

        elif path == '/login.php':
            html = self.render_header("Login - ZAMSTAY") + self.render_navbar(session_user, "login.php") + f'''
            <main class="main-content" style="max-width:500px;">
                {flash_html}
                <div class="card" style="padding:2.25rem; margin-top:2rem;">
                    <h2 style="text-align:center; margin-bottom:1.5rem; font-weight:800;">Sign In to ZAMSTAY</h2>
                    
                    <div style="background:rgba(16,185,129,0.1); border:1px dashed var(--accent-emerald); padding:1rem; border-radius:var(--radius-md); margin-bottom:1.5rem; text-align:center;">
                        <div style="font-size:0.8rem; font-weight:700; color:var(--accent-emerald); margin-bottom:0.5rem;">⚡ QUICK DEMO LOGINS</div>
                        <div style="display:flex; gap:0.5rem; justify-content:center;">
                            <button type="button" class="btn btn-sm btn-secondary" data-demo-role="student">Student</button>
                            <button type="button" class="btn btn-sm btn-secondary" data-demo-role="owner">Owner</button>
                            <button type="button" class="btn btn-sm btn-secondary" data-demo-role="admin">Admin</button>
                        </div>
                    </div>

                    <form action="/auth/login_process.php" method="POST" style="display:flex; flex-direction:column; gap:1rem;">
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" id="email" name="email" class="form-input" placeholder="student@unza.zm" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" id="password" name="password" class="form-input" value="Password123!" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:0.5rem;">Sign In</button>
                    </form>
                </div>
            </main>
            ''' + self.render_footer()

        elif path == '/register.php':
            html = self.render_header("Register - ZAMSTAY") + self.render_navbar(session_user, "register.php") + f'''
            <main class="main-content" style="max-width:550px;">
                {flash_html}
                <div class="card" style="padding:2.25rem; margin-top:2rem;">
                    <h2 style="text-align:center; margin-bottom:1.5rem; font-weight:800;">Create ZAMSTAY Account</h2>
                    <form action="/auth/register_process.php" method="POST" style="display:flex; flex-direction:column; gap:1rem;">
                        <div class="form-group">
                            <label class="form-label">I am a:</label>
                            <select name="role" class="form-select">
                                <option value="student">Student looking for hostel</option>
                                <option value="owner">Property Owner / Landlord</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-input" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%;">Create Account</button>
                    </form>
                </div>
            </main>
            ''' + self.render_footer()

        elif path == '/dashboard.php':
            if not session_user:
                self.send_response(302)
                self.send_header('Location', '/login.php')
                self.end_headers()
                return

            role = session_user['role']
            
            if role == 'student':
                cursor.execute("SELECT b.*, h.title as house_title, h.price_per_month, u.full_name as owner_name FROM bookings b JOIN boarding_houses h ON b.house_id = h.id JOIN users u ON h.owner_id = u.id WHERE b.student_id = ?", (session_user['id'],))
                bookings = cursor.fetchall()
                
                b_rows = ''
                for b in bookings:
                    b_rows += f'<tr><td><strong>{b["house_title"]}</strong></td><td>K{b["price_per_month"]:,.0f}</td><td>{b["move_in_date"]}</td><td><span class="status-badge badge-{b["status"]}">{b["status"].upper()}</span></td></tr>'

                content = f'''
                <h2 style="margin-bottom:1rem;">My Accommodation Bookings</h2>
                <div class="table-container">
                    <table class="table">
                        <thead><tr><th>Boarding House</th><th>Monthly Rent</th><th>Move-In Date</th><th>Status</th></tr></thead>
                        <tbody>{b_rows or "<tr><td colspan='4'>No bookings yet.</td></tr>"}</tbody>
                    </table>
                </div>
                '''
            elif role == 'owner':
                cursor.execute("SELECT b.*, h.title as house_title, u.full_name as student_name FROM bookings b JOIN boarding_houses h ON b.house_id = h.id JOIN users u ON b.student_id = u.id WHERE h.owner_id = ?", (session_user['id'],))
                reqs = cursor.fetchall()
                
                req_rows = ''
                for r in reqs:
                    req_rows += f'''
                    <tr>
                        <td>{r["student_name"]}</td>
                        <td>{r["house_title"]}</td>
                        <td>{r["move_in_date"]}</td>
                        <td><span class="status-badge badge-{r["status"]}">{r["status"].upper()}</span></td>
                        <td>
                            <form action="/dashboard.php" method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="update_booking">
                                <input type="hidden" name="booking_id" value="{r["id"]}">
                                <input type="hidden" name="status" value="accepted">
                                <button type="submit" class="btn btn-primary btn-sm">Accept</button>
                            </form>
                        </td>
                    </tr>
                    '''

                content = f'''
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                    <h2>Incoming Student Booking Requests</h2>
                    <a href="/add_house.php" class="btn btn-primary btn-sm">+ Post Listing</a>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead><tr><th>Student</th><th>Property</th><th>Move-In Date</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>{req_rows or "<tr><td colspan='5'>No incoming booking requests.</td></tr>"}</tbody>
                    </table>
                </div>
                '''
            else: # admin
                cursor.execute("SELECT h.*, u.full_name as owner_name FROM boarding_houses h JOIN users u ON h.owner_id = u.id WHERE h.status='pending'")
                pend_houses = cursor.fetchall()
                
                ph_rows = ''
                for ph in pend_houses:
                    ph_rows += f'''
                    <tr>
                        <td>{ph["title"]}</td>
                        <td>{ph["owner_name"]}</td>
                        <td>
                            <form action="/dashboard.php" method="POST">
                                <input type="hidden" name="action" value="approve_house">
                                <input type="hidden" name="house_id" value="{ph["id"]}">
                                <button type="submit" class="btn btn-primary btn-sm">Approve Listing</button>
                            </form>
                        </td>
                    </tr>
                    '''

                content = f'''
                <h2>Admin Moderation Panel</h2>
                <div class="card" style="padding:1.5rem; margin-top:1rem;">
                    <h3>Pending House Listings Queue</h3>
                    <div class="table-container" style="margin-top:1rem;">
                        <table class="table">
                            <thead><tr><th>House Title</th><th>Owner</th><th>Action</th></tr></thead>
                            <tbody>{ph_rows or "<tr><td colspan='3'>All house listings approved! Queue clean.</td></tr>"}</tbody>
                        </table>
                    </div>
                </div>
                '''

            html = self.render_header("Dashboard - ZAMSTAY") + self.render_navbar(session_user, "dashboard.php") + f'''
            <main class="main-content">
                {flash_html}
                <div class="card" style="padding:1.5rem; margin-bottom:2rem; border-color:var(--accent-emerald-glow);">
                    <h2>Welcome, {session_user["full_name"]}</h2>
                    <p style="color:var(--text-secondary);">Role: <span class="role-tag role-{role}">{role.upper()}</span> | {session_user["email"]}</p>
                </div>
                {content}
            </main>
            ''' + self.render_footer()

        elif path == '/add_house.php':
            if not session_user or session_user['role'] not in ['owner', 'admin']:
                self.send_response(302)
                self.send_header('Location', '/login.php')
                self.end_headers()
                return

            html = self.render_header("Add Listing - ZAMSTAY") + self.render_navbar(session_user, "add_house.php") + f'''
            <main class="main-content" style="max-width:700px;">
                {flash_html}
                <div class="card" style="padding:2rem;">
                    <h2 style="margin-bottom:1.5rem;">List New Boarding House</h2>
                    <form action="/add_house.php" method="POST" style="display:flex; flex-direction:column; gap:1.2rem;">
                        <div class="form-group">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" class="form-input" placeholder="e.g. Great East Sunview Hostels" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">University</label>
                            <select name="university" class="form-select">
                                <option value="University of Zambia (UNZA)">UNZA Lusaka</option>
                                <option value="Copperbelt University (CBU)">CBU Kitwe</option>
                                <option value="Mulungushi University">Mulungushi Kabwe</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Address</label>
                            <input type="text" name="location_address" class="form-input" placeholder="Plot 12 Kalingalinga, Lusaka" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Monthly Rent (ZMW)</label>
                            <input type="number" name="price_per_month" class="form-input" value="2200" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-textarea" rows="3" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Publish Boarding House</button>
                    </form>
                </div>
            </main>
            ''' + self.render_footer()
        else:
            html = self.render_header("404 Not Found") + self.render_navbar(session_user, "") + '<main class="main-content"><h1>404 Page Not Found</h1></main>' + self.render_footer()

        self.wfile.write(html.encode('utf-8'))

    def do_POST(self):
        content_length = int(self.headers['Content-Length'])
        post_data = self.rfile.read(content_length).decode('utf-8')
        form = urllib.parse.parse_qs(post_data)

        sid, session = self.get_session()
        parsed = urllib.parse.urlparse(self.path)
        path = parsed.path

        conn = get_db()
        cursor = conn.cursor()

        redirect_path = '/dashboard.php'

        if path == '/auth/login_process.php':
            email = form.get('email', [''])[0].strip()
            cursor.execute("SELECT * FROM users WHERE email = ?", (email,))
            user = cursor.fetchone()
            if user:
                session['user'] = {
                    'id': user['id'],
                    'full_name': user['full_name'],
                    'email': user['email'],
                    'role': user['role'],
                    'phone': user['phone'],
                    'university': user['university'],
                    'is_verified': user['is_verified']
                }
                session['flash_msg'] = f"Welcome back, {user['full_name']}!"
                redirect_path = '/dashboard.php'
            else:
                session['flash_err'] = "Invalid credentials."
                redirect_path = '/login.php'

        elif path == '/auth/register_process.php':
            name = form.get('full_name', [''])[0].strip()
            email = form.get('email', [''])[0].strip()
            role = form.get('role', ['student'])[0].strip()
            cursor.execute("INSERT INTO users (full_name, email, password, role, is_verified) VALUES (?, ?, 'hash', ?, 0)", (name, email, role))
            conn.commit()
            new_id = cursor.lastrowid
            session['user'] = {'id': new_id, 'full_name': name, 'email': email, 'role': role, 'phone': '', 'university': '', 'is_verified': 0}
            session['flash_msg'] = "Account created successfully!"
            redirect_path = '/dashboard.php'

        elif path.startswith('/house_details.php'):
            hid = parsed.query.split('id=')[-1] if 'id=' in parsed.query else '1'
            act = form.get('action_type', [''])[0]
            if act == 'request_booking' and session.get('user'):
                mdate = form.get('move_in_date', ['2026-09-01'])[0]
                cursor.execute("INSERT INTO bookings (house_id, student_id, room_type, move_in_date, status) VALUES (?, ?, 'Single Room', ?, 'pending')", (hid, session['user']['id'], mdate))
                conn.commit()
                session['flash_msg'] = "Booking request submitted to landlord!"
            redirect_path = f'/house_details.php?id={hid}'

        elif path == '/add_house.php':
            if session.get('user'):
                title = form.get('title', ['New Hostel'])[0]
                uni = form.get('university', ['UNZA'])[0]
                addr = form.get('location_address', ['Lusaka'])[0]
                price = float(form.get('price_per_month', ['2000'])[0])
                desc = form.get('description', [''])[0]
                cursor.execute("INSERT INTO boarding_houses (owner_id, title, description, university, location_address, price_per_month, status) VALUES (?, ?, ?, ?, ?, ?, 'approved')", (session['user']['id'], title, desc, uni, addr, price))
                conn.commit()
                session['flash_msg'] = "New house listing published!"
            redirect_path = '/dashboard.php'

        elif path == '/dashboard.php':
            act = form.get('action', [''])[0]
            if act == 'update_booking':
                bid = form.get('booking_id', ['0'])[0]
                st = form.get('status', ['accepted'])[0]
                cursor.execute("UPDATE bookings SET status=? WHERE id=?", (st, bid))
                conn.commit()
                session['flash_msg'] = f"Booking request status updated to {st}."
            elif act == 'approve_house':
                hid = form.get('house_id', ['0'])[0]
                cursor.execute("UPDATE boarding_houses SET status='approved' WHERE id=?", (hid,))
                conn.commit()
                session['flash_msg'] = "House listing approved!"

        self.send_response(302)
        self.send_header('Location', redirect_path)
        self.send_session_cookie(sid)
        self.end_headers()

if __name__ == '__main__':
    with socketserver.TCPServer(("", PORT), ZAMSTAYHandler) as httpd:
        print(f"ZAMSTAY Web Application running live at http://127.0.0.1:{PORT}")
        httpd.serve_forever()
