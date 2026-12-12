from __future__ import annotations

import os
import queue
import re
import shutil
import socket
import subprocess
import threading
import tkinter as tk
import webbrowser
from pathlib import Path
from tkinter import messagebox, ttk

ROOT = Path(__file__).resolve().parent
ENV_FILE = ROOT / ".env"
ENV_EXAMPLE = ROOT / ".env.example"
SITE_URL = "http://localhost:3000"

BG = "#f5f7fb"
PANEL = "#ffffff"
PANEL_LIGHT = "#f1f5f9"
TEXT = "#0f172a"
MUTED = "#475569"
TEAL = "#0c086b"
TEAL_DARK = "#e0e7ff"
BORDER = "#dbe3ee"
RED = "#b42318"
GREEN = "#167044"


class SetupApp:
    def __init__(self, root: tk.Tk):
        self.root = root
        self.root.title("SmartStudyPro | Setup")
        screen_width = self.root.winfo_screenwidth()
        screen_height = self.root.winfo_screenheight()
        width = min(1040, max(760, screen_width - 80))
        height = min(820, max(560, screen_height - 80))
        self.root.geometry(f"{width}x{height}")
        self.root.minsize(min(760, width), min(560, height))
        self.root.configure(bg=BG)
        self.events: queue.Queue = queue.Queue()
        self.busy = False
        self.server: subprocess.Popen | None = None
        self.php = shutil.which("php")
        self.theme = "light"
        self._style()
        self._build()
        self.root.after(100, self._poll_events)
        self.root.protocol("WM_DELETE_WINDOW", self._close)

    def _style(self):
        style = ttk.Style()
        style.theme_use("clam")
        style.configure("TProgressbar", troughcolor=PANEL_LIGHT, background=TEAL,
                        bordercolor=PANEL_LIGHT, lightcolor=TEAL, darkcolor=TEAL)
        style.configure("TEntry", fieldbackground=PANEL_LIGHT, foreground=TEXT,
                        insertcolor=TEXT, bordercolor=BORDER, padding=10)
        style.configure("TCheckbutton", background=PANEL, foreground=TEXT,
                        font=("Plus Jakarta Sans", 10))
        style.map("TCheckbutton", background=[("active", PANEL)],
                  foreground=[("active", TEXT)])

    def _set_theme(self, theme: str):
        themes = {
            "light": {"bg": "#f5f7fb", "panel": "#ffffff", "panel_light": "#f1f5f9", "text": "#0f172a", "muted": "#475569", "brand": "#0c086b", "accent": "#e66a00", "border": "#dbe3ee", "log_bg": "#0f172a", "log_fg": "#e2e8f0", "red": "#b42318", "green": "#167044"},
            "dark": {"bg": "#0b1020", "panel": "#111827", "panel_light": "#172033", "text": "#f8fafc", "muted": "#cbd5e1", "brand": "#c7d2fe", "accent": "#ff8a1a", "border": "#334155", "log_bg": "#070c18", "log_fg": "#dbeafe", "red": "#ff8a7d", "green": "#5fd391"},
        }
        if theme not in themes:
            return
        old = themes[self.theme]
        new = themes[theme]
        replacements = {old[key]: new[key] for key in old}
        replacements.update({
            "#062320": "#0b1020" if theme == "dark" else "#ffffff",
            "#65e5d4": "#ff9a3d" if theme == "dark" else "#cc5e00",
            "#cc5e00": "#ff9a3d" if theme == "dark" else "#cc5e00",
            "#070443": "#e0e7ff" if theme == "dark" else "#070443",
            "#ffffff": "#0b1020" if theme == "dark" else "#ffffff",
            "#fee4e2": "#3d1815" if theme == "dark" else "#fee4e2",
            "#fecdca": "#54231e" if theme == "dark" else "#fecdca",
            "#ffc2c2": "#ffb4aa" if theme == "dark" else "#ffc2c2",
            "#59313c": "#6b3038" if theme == "dark" else "#59313c",
        })
        def recolor(widget):
            for option in ("bg", "fg", "background", "foreground", "activebackground",
                           "activeforeground", "highlightbackground", "insertbackground"):
                try:
                    value = widget.cget(option)
                    if value in replacements:
                        widget.configure(**{option: replacements[value]})
                except tk.TclError:
                    pass
            for child in widget.winfo_children():
                recolor(child)
        recolor(self.root)
        self.root.configure(bg=new["bg"])
        style = ttk.Style()
        style.configure("TProgressbar", troughcolor=new["panel_light"], background=new["accent"],
                        bordercolor=new["panel_light"], lightcolor=new["accent"], darkcolor=new["accent"])
        style.configure("TEntry", fieldbackground=new["panel_light"], foreground=new["text"],
                        insertcolor=new["text"], bordercolor=new["border"],
                        lightcolor=new["border"], darkcolor=new["border"], padding=10)
        style.map("TEntry", fieldbackground=[("disabled", new["panel_light"])],
                  foreground=[("disabled", new["muted"])])
        style.configure("TCheckbutton", background=new["panel"], foreground=new["text"])
        style.map("TCheckbutton", background=[("active", new["panel"])],
                  foreground=[("active", new["text"])])
        self.log.tag_configure("good", foreground=new["green"])
        self.log.tag_configure("bad", foreground=new["red"])
        self.log.tag_configure("accent", foreground=new["accent"])
        self.light_btn.configure(bg=new["brand"] if theme == "light" else new["panel_light"],
                                 fg="#ffffff" if theme == "light" else new["text"])
        self.dark_btn.configure(bg=new["panel_light"] if theme == "light" else new["accent"],
                                fg=new["text"] if theme == "light" else "#0b1020")
        self.start_btn.configure(bg=new["accent"], fg="#0c086b",
                                 activebackground="#cc5e00" if theme == "light" else "#ff9a3d",
                                 activeforeground="#0c086b")
        self.open_btn.configure(bg=new["panel_light"], fg=new["text"],
                                activebackground=new["border"], activeforeground=new["text"])
        self.stop_btn.configure(bg="#fee4e2" if theme == "light" else "#3d1815",
                                fg=new["red"], activebackground="#fecdca" if theme == "light" else "#54231e",
                                activeforeground=new["text"])
        self.theme = theme

    def _build(self):
        self.canvas = tk.Canvas(self.root, bg=BG, highlightthickness=0, borderwidth=0)
        scrollbar = ttk.Scrollbar(self.root, orient="vertical", command=self.canvas.yview)
        self.canvas.configure(yscrollcommand=scrollbar.set)
        scrollbar.pack(side="right", fill="y")
        self.canvas.pack(side="left", fill="both", expand=True)
        shell = tk.Frame(self.canvas, bg=BG)
        self.canvas_window = self.canvas.create_window((0, 0), window=shell, anchor="nw")
        shell.bind("<Configure>", self._update_scroll_region)
        self.canvas.bind("<Configure>", lambda event: self.canvas.itemconfigure(self.canvas_window, width=event.width))
        self.canvas.bind_all("<MouseWheel>", self._on_mousewheel)
        shell.configure(padx=28, pady=24)

        header = tk.Frame(shell, bg=BG)
        header.pack(fill="x", pady=(0, 20))
        brand = tk.Frame(header, bg=BG)
        brand.pack(side="left")
        logo_path = ROOT / "public" / "assets" / "images" / "smartstudypro-logo.png"
        self.logo_image = None
        if logo_path.is_file():
            try:
                self.logo_image = tk.PhotoImage(file=str(logo_path)).subsample(9, 9)
            except tk.TclError:
                self.logo_image = None
        if self.logo_image:
            tk.Label(brand, image=self.logo_image, bg=BG).pack(side="left", padx=(0, 13))
        else:
            tk.Label(brand, text="S", bg=TEAL_DARK, fg=TEAL, width=2, font=("Plus Jakarta Sans", 25, "bold")).pack(side="left", padx=(0, 13))
        titles = tk.Frame(brand, bg=BG)
        titles.pack(side="left")
        tk.Label(titles, text="SmartStudyPro", bg=BG, fg=TEXT,
                 font=("Outfit", 23, "bold")).pack(anchor="w")
        tk.Label(titles, text="LOCAL ENVIRONMENT SETUP", bg=BG, fg=TEAL,
                 font=("Plus Jakarta Sans", 9, "bold")).pack(anchor="w", pady=(1, 0))
        theme_box = tk.Frame(header, bg=BG)
        theme_box.pack(side="right", pady=8)
        tk.Label(theme_box, text="APPEARANCE", bg=BG, fg=MUTED,
                 font=("Plus Jakarta Sans", 8, "bold")).pack(anchor="e", pady=(0, 5))
        theme_actions = tk.Frame(theme_box, bg=BG)
        theme_actions.pack(anchor="e")
        self.light_btn = tk.Button(theme_actions, text="Light", command=lambda: self._set_theme("light"),
                                   bg=TEAL, fg="#ffffff", relief="flat", bd=0,
                                   padx=12, pady=6, cursor="hand2")
        self.light_btn.pack(side="left", padx=(0, 5))
        self.dark_btn = tk.Button(theme_actions, text="Dark", command=lambda: self._set_theme("dark"),
                                  bg=PANEL_LIGHT, fg=TEXT, relief="flat", bd=0,
                                  padx=12, pady=6, cursor="hand2")
        self.dark_btn.pack(side="left")

        hero = tk.Frame(shell, bg=PANEL, highlightbackground=BORDER, highlightthickness=1)
        hero.pack(fill="x", pady=(0, 16))
        hero_inner = tk.Frame(hero, bg=PANEL)
        hero_inner.pack(fill="x", padx=24, pady=21)
        tk.Label(hero_inner, text="Let's get your platform ready.",
                 bg=PANEL, fg=TEXT, font=("Outfit", 20, "bold")).pack(anchor="w")
        tk.Label(hero_inner,
                 text="We'll configure your environment, prepare the database, register your administrator for email verification, and launch your site.",
                 bg=PANEL, fg=MUTED, font=("Plus Jakarta Sans", 10),
                 wraplength=900, justify="left").pack(anchor="w", pady=(7, 0))

        content = tk.Frame(shell, bg=BG)
        content.pack(fill="both", expand=True)
        left = tk.Frame(content, bg=PANEL, highlightbackground=BORDER, highlightthickness=1)
        left.pack(side="left", fill="y", padx=(0, 16))
        left.configure(width=355)
        left.pack_propagate(False)
        right = tk.Frame(content, bg=PANEL, highlightbackground=BORDER, highlightthickness=1)
        right.pack(side="left", fill="both", expand=True)

        form = tk.Frame(left, bg=PANEL)
        form.pack(fill="x", padx=22, pady=22)
        tk.Label(form, text="ADMINISTRATOR", bg=PANEL, fg=TEAL,
                 font=("Plus Jakarta Sans", 9, "bold")).pack(anchor="w")
        tk.Label(form, text="Register your administrator", bg=PANEL, fg=TEXT,
                 font=("Outfit", 15, "bold")).pack(anchor="w", pady=(5, 17))

        tk.Label(form, text="Full name", bg=PANEL, fg=MUTED,
                 font=("Plus Jakarta Sans", 9, "bold")).pack(anchor="w", pady=(0, 6))
        self.name_var = tk.StringVar()
        self.name_entry = ttk.Entry(form, textvariable=self.name_var)
        self.name_entry.pack(fill="x", pady=(0, 14))

        tk.Label(form, text="Email address", bg=PANEL, fg=MUTED,
                 font=("Plus Jakarta Sans", 9, "bold")).pack(anchor="w", pady=(0, 6))
        self.email_var = tk.StringVar()
        self.email_entry = ttk.Entry(form, textvariable=self.email_var)
        self.email_entry.pack(fill="x", pady=(0, 13))

        tk.Label(form, text="Create password", bg=PANEL, fg=MUTED,
                 font=("Plus Jakarta Sans", 9, "bold")).pack(anchor="w", pady=(0, 6))
        self.password_var = tk.StringVar()
        self.password_entry = ttk.Entry(form, textvariable=self.password_var, show="*")
        self.password_entry.pack(fill="x", pady=(0, 4))
        tk.Label(form, text="At least 10 characters", bg=PANEL, fg=MUTED,
                 font=("Plus Jakarta Sans", 8)).pack(anchor="w", pady=(0, 10))

        tk.Label(form, text="Confirm password", bg=PANEL, fg=MUTED,
                 font=("Plus Jakarta Sans", 9, "bold")).pack(anchor="w", pady=(0, 6))
        self.password_confirm_var = tk.StringVar()
        self.password_confirm_entry = ttk.Entry(form, textvariable=self.password_confirm_var, show="*")
        self.password_confirm_entry.pack(fill="x", pady=(0, 15))

        self.demo_var = tk.BooleanVar(value=False)
        ttk.Checkbutton(form, text="Add sample courses and products",
                        variable=self.demo_var).pack(anchor="w", pady=(0, 18))

        self.start_btn = tk.Button(form, text="  Set up SmartStudyPro  ",
                                   command=self.start_setup, bg="#e66a00", fg="#0c086b",
                                   activebackground="#cc5e00", activeforeground="#0c086b",
                                   relief="flat", bd=0, cursor="hand2",
                                   font=("Plus Jakarta Sans", 11, "bold"), pady=12)
        self.start_btn.pack(fill="x")
        tk.Label(form, text="Your existing .env is preserved. Existing databases\nare protected from accidental re-installation.",
                 bg=PANEL, fg=MUTED, font=("Plus Jakarta Sans", 9),
                 justify="left").pack(anchor="w", pady=(15, 0))

        status = tk.Frame(right, bg=PANEL)
        status.pack(fill="x", padx=22, pady=(22, 13))
        tk.Label(status, text="INSTALLATION PROGRESS", bg=PANEL, fg=TEAL,
                 font=("Plus Jakarta Sans", 9, "bold")).pack(anchor="w")
        self.status_var = tk.StringVar(value="Waiting to start")
        tk.Label(status, textvariable=self.status_var, bg=PANEL, fg=TEXT,
                 font=("Plus Jakarta Sans", 14, "bold")).pack(anchor="w", pady=(5, 10))
        self.progress = ttk.Progressbar(status, mode="determinate", maximum=6)
        self.progress.pack(fill="x")

        self.log = tk.Text(right, bg="#0f172a", fg="#e2e8f0", insertbackground=TEXT,
                           relief="flat", bd=0, wrap="word", padx=15, pady=13,
                           font=("Consolas", 9), height=18, state="disabled")
        self.log.pack(fill="both", expand=True, padx=22, pady=(0, 14))
        self.log.tag_configure("good", foreground=GREEN)
        self.log.tag_configure("bad", foreground=RED)
        self.log.tag_configure("accent", foreground=TEAL)

        actions = tk.Frame(right, bg=PANEL)
        actions.pack(fill="x", padx=22, pady=(0, 20))
        self.open_btn = tk.Button(actions, text="Open website", command=self.open_site,
                                  state="disabled", bg=PANEL_LIGHT, fg=TEXT,
                                  activebackground=BORDER, activeforeground=TEXT,
                                  relief="flat", bd=0, padx=15, pady=9, cursor="hand2")
        self.open_btn.pack(side="left")
        self.stop_btn = tk.Button(actions, text="Stop server", command=self.stop_server,
                                  state="disabled", bg="#3b2530", fg="#ffc2c2",
                                  activebackground="#59313c", activeforeground=TEXT,
                                  relief="flat", bd=0, padx=15, pady=9, cursor="hand2")
        self.stop_btn.pack(side="left", padx=(9, 0))
        self.footer_var = tk.StringVar(value="PHP runtime: checking...")
        tk.Label(shell, textvariable=self.footer_var, bg=BG, fg=MUTED,
                 font=("Plus Jakarta Sans", 9)).pack(anchor="w", pady=(13, 0))
        if self.php:
            self.footer_var.set(f"PHP executable: {self.php}")
            self._log("PHP executable detected.", "good")
        else:
            self.footer_var.set("PHP not found. Install PHP 8.2+ and add it to PATH.")
            self._log("PHP was not found in PATH. Install PHP 8.2+ before setup.", "bad")
        self._set_theme("light")

    def _log(self, message: str, tag: str = ""):
        self.log.configure(state="normal")
        self.log.insert("end", message.rstrip() + "\n", tag)
        self.log.see("end")
        self.log.configure(state="disabled")

    def _run(self, args: list[str], label: str, step: int, stdin_text: str | None = None):
        self.events.put(("status", label, step))
        self.events.put(("log", f"> {' '.join(args)}", "accent"))
        proc = subprocess.Popen(args, cwd=ROOT, stdin=subprocess.PIPE if stdin_text is not None else subprocess.DEVNULL,
                                stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True,
                                encoding="utf-8", errors="replace", bufsize=1,
                                creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))
        if stdin_text is not None and proc.stdin is not None:
            proc.stdin.write(stdin_text)
            proc.stdin.close()
        assert proc.stdout is not None
        for line in proc.stdout:
            self.events.put(("log", line, ""))
        code = proc.wait()
        if code != 0:
            raise RuntimeError(f"{label} failed with exit code {code}.")

    def start_setup(self):
        if self.busy:
            return
        if not self.php:
            messagebox.showerror("PHP required", "PHP 8.2 or newer was not found in PATH.")
            return
        name = self.name_var.get().strip()
        email = self.email_var.get().strip()
        if not name:
            messagebox.showwarning("Administrator name required", "Enter the administrator's name.")
            self.name_entry.focus_set()
            return
        if not re.fullmatch(r"[^@\s]+@[^@\s]+\.[^@\s]+", email):
            messagebox.showwarning("Valid email required", "Enter a valid administrator email address.")
            self.email_entry.focus_set()
            return
        password = self.password_var.get()
        if len(password) < 10:
            messagebox.showwarning("Password too short", "Choose a password with at least 10 characters.")
            self.password_entry.focus_set()
            return
        if password != self.password_confirm_var.get():
            messagebox.showwarning("Passwords do not match", "Enter the same password in both password fields.")
            self.password_confirm_entry.focus_set()
            return
        if not ENV_FILE.exists() and not ENV_EXAMPLE.is_file():
            messagebox.showerror("Missing configuration", ".env.example could not be found.")
            return
        if self._database_exists():
            messagebox.showerror(
                "Existing installation detected",
                "A SmartStudyPro database already exists.\n\nThis first-run setup will not overwrite or reset an existing administrator.\n\nFor an existing installation, run:\nphp tools/provision.php")
            return
        if not self._port_available(3000):
            messagebox.showerror(
                "Local server port is busy",
                "Port 3000 is already in use.\n\nClose the other application using localhost:3000, then start setup again. No installation changes have been made."
            )
            return
        self.busy = True
        self.start_btn.configure(state="disabled", text="Setting up...")
        self.progress.configure(value=0)
        threading.Thread(target=self._setup_worker, args=(name, email, password, self.demo_var.get()),
                         daemon=True).start()

    def _update_scroll_region(self, _event=None):
        self.canvas.configure(scrollregion=self.canvas.bbox("all"))

    def _on_mousewheel(self, event):
        if self.canvas.winfo_exists():
            self.canvas.yview_scroll(int(-1 * (event.delta / 120)), "units")

    def _port_available(self, port: int) -> bool:
        try:
            with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as probe:
                probe.bind(("127.0.0.1", port))
            return True
        except OSError:
            return False

    def _database_exists(self) -> bool:
        db_path = "storage/database/smartstudypro.sqlite"
        if ENV_FILE.is_file():
            try:
                for line in ENV_FILE.read_text(encoding="utf-8").splitlines():
                    match = re.match(r"^\s*DB_PATH\s*=\s*(.*?)\s*$", line)
                    if match:
                        db_path = match.group(1).strip().strip('"').strip("'")
                        break
            except OSError:
                pass
        path = Path(db_path)
        if not path.is_absolute():
            path = ROOT / path
        return path.exists()

    def _setup_worker(self, name: str, email: str, password: str, demo: bool):
        try:
            if not ENV_FILE.exists():
                self.events.put(("log", "Creating .env from .env.example...", "accent"))
                shutil.copy2(ENV_EXAMPLE, ENV_FILE)
            else:
                self.events.put(("log", "Existing .env found; preserving it.", "good"))

            self._run([self.php, "tools/check-host.php"], "Checking PHP requirements", 1)
            self._run([self.php, "tools/configure-certificate-keys.php"],
                      "Preparing certificate signing keys", 2)
            self._run([self.php, "tools/provision.php"],
                      "Running migrations and base provisioning", 3)
            self._run([self.php, "tools/create-admin.php", "--password-stdin",
                       f"--email={email}", f"--name={name}"],
                      "Registering administrator for email verification", 4, password + "\n")
            if demo:
                self._run([self.php, "tools/seed-demo.php"],
                          "Loading sample courses and products", 5)
            else:
                self.events.put(("status", "Skipping optional demo content", 5))
                self.events.put(("log", "Demo content skipped.", ""))
            self.events.put(("status", "Starting SmartStudyPro", 6))
            self.events.put(("log", "Starting local PHP server at " + SITE_URL, "good"))
            server = subprocess.Popen([self.php, "-S", "localhost:3000", "-t", "public", "public/router.php"],
                                      cwd=ROOT, stdout=subprocess.PIPE, stderr=subprocess.STDOUT,
                                      text=True, encoding="utf-8", errors="replace", bufsize=1,
                                      creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))
            self.events.put(("server", server))
            if server.stdout:
                for line in server.stdout:
                    self.events.put(("log", line, ""))
            code = server.wait()
            self.events.put(("server_exit", code))
        except Exception as exc:
            self.events.put(("failed", str(exc)))

    def _poll_events(self):
        try:
            while True:
                event = self.events.get_nowait()
                kind = event[0]
                if kind == "log":
                    self._log(event[1], event[2])
                elif kind == "status":
                    self.status_var.set(event[1])
                    self.progress.configure(value=event[2])
                elif kind == "server":
                    self.server = event[1]
                    self.open_btn.configure(state="normal")
                    self.stop_btn.configure(state="normal")
                    self.status_var.set("SmartStudyPro is running")
                    self._log("Setup complete. Verify the administrator email before signing in.", "good")
                    self.busy = False
                    self.start_btn.configure(state="disabled", text="Setup complete")
                elif kind == "server_exit":
                    self.server = None
                    self.stop_btn.configure(state="disabled")
                    self._log(f"Local server stopped (exit {event[1]}).")
                    self.status_var.set("Server stopped")
                elif kind == "failed":
                    self.busy = False
                    self.start_btn.configure(state="normal", text="  Retry setup  ")
                    self.status_var.set("Setup needs attention")
                    self._log("SETUP FAILED: " + event[1], "bad")
                    messagebox.showerror("Setup failed", event[1] + "\n\nReview the setup log for details.")
        except queue.Empty:
            pass
        self.root.after(100, self._poll_events)

    def open_site(self):
        webbrowser.open(SITE_URL)

    def stop_server(self):
        if self.server and self.server.poll() is None:
            self.server.terminate()
            self._log("Stopping local server...", "accent")
        self.stop_btn.configure(state="disabled")

    def _close(self):
        if self.server and self.server.poll() is None:
            if not messagebox.askyesno("Stop SmartStudyPro?", "The local server is running. Stop it and close setup?"):
                return
            self.server.terminate()
        self.root.destroy()


if __name__ == "__main__":
    window = tk.Tk()
    SetupApp(window)
    window.mainloop()
