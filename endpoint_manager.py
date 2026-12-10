#!/usr/bin/env python3
"""
Flexible Endpoint & Hosting Manager + One-Click APK Builder for Ninja Heroes Private Server.
Supports:
- Local Offline Mode (e.g. http://192.168.100.87 + ws://192.168.100.87:8080)
- Any Cloud Hosting / cPanel / VPS Domain (e.g. https://nh-baru.my.id + ws port 80 proxy or 8080 direct)
"""
import argparse
import datetime
import glob
import hashlib
import json
import os
import re
import shutil
import socket
import struct
import subprocess
import sys
import tempfile
import zipfile

PROJ_DIR = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(PROJ_DIR, "py_modules"))

SRC_APK = os.path.join(PROJ_DIR, "HERO LEGEND ORI.apk")
OUT_PUBLIC_APK = os.path.join(PROJ_DIR, "public", "download", "OkkaNHNE-Private.apk")
OUT_ROOT_APK = os.path.join(PROJ_DIR, "OkkaNHNE-Private.apk")
ENDPOINT_CFG_PATH = os.path.join(PROJ_DIR, "storage", "app", "endpoint_config.json")
ENV_PATH = os.path.join(PROJ_DIR, ".env")
LAST_IP_PATH = os.path.join(PROJ_DIR, ".last_synced_ip")

EMU_OTA_DIR = os.path.join(PROJ_DIR, "public", "gamedata_emu", "nh-ota")
EMU_REL_DIR = os.path.join(EMU_OTA_DIR, "releases", "1.0.0")
WORK_DIR = os.path.join(PROJ_DIR, "storage", "app", "apk_build_cache")


def detect_lan_ip() -> str:
    try:
        s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
        s.settimeout(1.0)
        s.connect(("8.8.8.8", 80))
        ip = s.getsockname()[0]
        s.close()
        if ip and not ip.startswith("127."):
            return ip
    except Exception:
        pass
    try:
        for info in socket.getaddrinfo(socket.gethostname(), None, socket.AF_INET):
            ip = info[4][0]
            if ip and not ip.startswith("127.") and not ip.startswith("169.254."):
                return ip
    except Exception:
        pass
    return "127.0.0.1"


def build_http_url(protocol: str, domain: str, http_port: int) -> str:
    proto = "https" if str(protocol).lower() == "https" else "http"
    dom = str(domain).strip().rstrip("/")
    dom = re.sub(r"^https?://", "", dom, flags=re.I)
    if ":" in dom:
        dom = dom.split(":", 1)[0]
    port = int(http_port or (443 if proto == "https" else 80))
    if (proto == "http" and port == 80) or (proto == "https" and port == 443):
        return f"{proto}://{dom}"
    return f"{proto}://{dom}:{port}"


def build_host_with_port(protocol: str, domain: str, http_port: int) -> str:
    url = build_http_url(protocol, domain, http_port)
    return re.sub(r"^https?://", "", url, flags=re.I)


def load_current_ota_version() -> int:
    mf_path = os.path.join(PROJ_DIR, "public", "gamedata", "manifest.json")
    if os.path.isfile(mf_path):
        try:
            return int(json.loads(open(mf_path, encoding="utf-8").read()).get("version") or 1005)
        except Exception:
            pass
    return 1005


def update_env_file(http_url: str, ws_host: str, ws_port: int, use_ws_proxy: bool):
    if not os.path.isfile(ENV_PATH):
        return
    txt = open(ENV_PATH, "r", encoding="utf-8").read()
    updates = {
        "APP_URL": http_url,
        "GAME_HOST": ws_host,
        "GAME_WS_PORT": str(int(ws_port if not use_ws_proxy else 8080)),
        "GAME_PUBLIC_WS_PORT": str(int(ws_port)),
    }
    for k, v in updates.items():
        pat = rf"^{re.escape(k)}=.*$"
        if re.search(pat, txt, flags=re.M):
            txt = re.sub(pat, f"{k}={v}", txt, flags=re.M)
        else:
            txt = txt.rstrip("\n") + f"\n{k}={v}\n"
    open(ENV_PATH, "w", encoding="utf-8", newline="\n").write(txt)
    print(f"  [OK] Updated .env -> APP_URL={http_url}, GAME_HOST={ws_host}, WS_PORT={ws_port}")


def update_database_servers(ws_host: str, ws_port: int):
    if not os.path.isfile(ENV_PATH):
        return
    env_vals = {}
    for ln in open(ENV_PATH, encoding="utf-8").read().splitlines():
        ln = ln.strip()
        if ln and not ln.startswith("#") and "=" in ln:
            k, v = ln.split("=", 1)
            env_vals[k.strip()] = v.strip().strip('"').strip("'")
    try:
        import pymysql
        conn = pymysql.connect(
            host=env_vals.get("DB_HOST", "127.0.0.1"),
            port=int(env_vals.get("DB_PORT", 3306) or 3306),
            user=env_vals.get("DB_USERNAME", "root"),
            password=env_vals.get("DB_PASSWORD", ""),
            database=env_vals.get("DB_DATABASE", "ninja_heroes"),
            charset="utf8mb4",
            autocommit=True,
        )
        with conn.cursor() as cur:
            cur.execute("""
                CREATE TABLE IF NOT EXISTS `game_servers` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `name` VARCHAR(100) NOT NULL,
                    `host` VARCHAR(100) NOT NULL DEFAULT '127.0.0.1',
                    `port` INT NOT NULL DEFAULT 8080,
                    `status` TINYINT NOT NULL DEFAULT 1,
                    `is_new` TINYINT NOT NULL DEFAULT 1,
                    `is_recommend` TINYINT NOT NULL DEFAULT 1,
                    `state_tag` VARCHAR(20) NOT NULL DEFAULT 'smooth',
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            """)
            cur.execute("SELECT COUNT(*) FROM game_servers")
            cnt = cur.fetchone()[0]
            if cnt == 0:
                cur.execute(
                    "INSERT INTO game_servers (name, host, port, status, is_new, is_recommend, state_tag) VALUES (%s, %s, %s, 1, 1, 1, 'smooth')",
                    ("S1 - Konoha Village", ws_host, int(ws_port)),
                )
            else:
                cur.execute("UPDATE game_servers SET host = %s, port = %s", (ws_host, int(ws_port)))
        conn.close()
        print(f"  [OK] Updated MySQL game_servers -> host={ws_host}, port={ws_port}")
    except Exception as eDb:
        print(f"  [i] Skipped MySQL game_servers update ({eDb})")


def patch_adapter_js_text(js_text: str, http_url: str, ws_host: str, ws_port: int) -> str:
    new_cfg = json.dumps({
        "http": http_url,
        "gameHost": ws_host,
        "wsPort": int(ws_port),
        "version": "1.1.3",
    })
    js_text, n_cfg = re.subn(
        r"var\s+__NH_BACKEND_CONFIG\s*=\s*\{[^;\n]+\};",
        f"var __NH_BACKEND_CONFIG={new_cfg};",
        js_text,
    )
    assert n_cfg >= 1, "Failed to find __NH_BACKEND_CONFIG in backend-adapter.js!"

    js_text = re.sub(r"REGISTER_URL\s*=\s*'[^']*'", f"REGISTER_URL = '{http_url}/register'", js_text)
    js_text = re.sub(r"FORGOT_URL\s*=\s*'[^']*'", f"FORGOT_URL = '{http_url}/login'", js_text)
    js_text = re.sub(r"DISCORD_URL\s*=\s*'[^']*'", f"DISCORD_URL = '{http_url}/'", js_text)

    # Update openURL domain redirect target at the end of backend-adapter.js
    js_text = re.sub(
        r'(ninjafighter\\\.com\)\(\\\/\[\\\^\\s\]\*\)\?/gi,")[^"]+(")',
        rf"\g<1>{http_url}\g<2>",
        js_text,
    )
    return js_text


def patch_recovered_runtime_text(js_text: str, protocol: str, host_with_port: str, http_url: str, ws_host: str, ws_port: int) -> str:
    proto = "https" if str(protocol).lower() == "https" else "http"
    replacements = [
        ("ws://games999.kageherostudio.com:6998/nadsocket", f"ws://{ws_host}:{ws_port}/nadsocket"),
        ("http://198.11.180.180:9001/", f"{http_url}/"),
        ("http://central.kageherostudio.com:80/", f"{http_url}/"),
        ("http://central.redgamestudio.com:9001/", f"{http_url}/"),
        ("http://ninjaheroesmobile.com", http_url),
        ("http://static.dreamjelly.com:8082/", f"{http_url}/"),
        ("http://static.ninjawar.dreamjelly.com:9000/", f"{http_url}/"),
        ("http://static.rzhd.dreamjelly.com:8082/", f"{http_url}/"),
        ("https://kageherostudio.com/costume/server_.php?fbid=", f"{http_url}/game/costume?fbid="),
        ("https://kageherostudio.com/forgetpass/", f"{http_url}/login"),
        ("https://kageherostudio.com/payment/server_.php?fbid=", f"{http_url}/game/payment?fbid="),
        ("https://redgamestudio.com/ninjaheroespayment/server_.php?fbid=", f"{http_url}/game/payment?fbid="),
        ("https://redgamestudio.com/transfer/", f"{http_url}/"),
        ("https://www.ninjaheroesnewera.com/redirectfb", f"{http_url}/"),
        ("https://www.redgamestudio.com/payment/server_.php?fbid=", f"{http_url}/game/payment?fbid="),
        ("https://www.studioninjafighter.com/payment/server_.php?fbid=", f"{http_url}/game/payment?fbid="),
        ("https://www.studioninjafighter.com/redirectfb", f"{http_url}/"),
        ('"http://games1."', f'"{proto}://"'),
        ('"http://games998."', f'"{proto}://"'),
        ('":9001/"', '"/"'),
        ('":9001"', '""'),
        ('"kageherostudio.com"', f'"{host_with_port}"'),
        ('"studioninjafighter.com"', f'"{host_with_port}"'),
    ]
    for old, new in replacements:
        js_text = js_text.replace(old, new)
    return js_text


def verify_js_syntax_if_node(js_bytes: bytes, label: str):
    node_bin = shutil.which("node")
    if not node_bin:
        return
    with tempfile.NamedTemporaryFile("wb", suffix=".js", delete=False) as tf:
        tf.write(js_bytes)
        tp = tf.name
    try:
        subprocess.run([node_bin, "--check", tp], check=True)
        print(f"  [OK] JS syntax verified: {label} ({len(js_bytes)} bytes)")
    finally:
        if os.path.exists(tp):
            os.remove(tp)


def sync_ota_and_manifests(http_url: str, ws_host: str, ws_port: int, ota_version: int) -> bytes:
    ota_ba_path = os.path.join(EMU_REL_DIR, "UI", "backend-adapter.js")
    assert os.path.isfile(ota_ba_path), f"Missing {ota_ba_path}"

    ota_ba_txt = open(ota_ba_path, "r", encoding="utf-8").read()
    patched_ba = patch_adapter_js_text(ota_ba_txt, http_url, ws_host, ws_port)
    ba_bytes = patched_ba.encode("utf-8")
    verify_js_syntax_if_node(ba_bytes, "OTA UI/backend-adapter.js")
    open(ota_ba_path, "wb").write(ba_bytes)

    gd_ba = os.path.join(PROJ_DIR, "gamedata", "files", "UI", "backend-adapter.js")
    if os.path.isdir(os.path.dirname(gd_ba)):
        open(gd_ba, "wb").write(ba_bytes)

    cached_hashes = {}
    for cand_mf in [
        os.path.join(PROJ_DIR, "public", "gamedata", "manifest.json"),
        os.path.join(EMU_OTA_DIR, "installed.json"),
    ]:
        if os.path.isfile(cand_mf):
            try:
                for item in json.loads(open(cand_mf, encoding="utf-8").read()).get("files", []):
                    cached_hashes[item["p"]] = (item["s"], item["h"])
                break
            except Exception:
                pass

    manifest_files = []
    for root, dirs, files in os.walk(EMU_REL_DIR):
        dirs.sort()
        for fn in sorted(files):
            fp = os.path.join(root, fn)
            rel_p = os.path.relpath(fp, EMU_REL_DIR).replace("\\", "/")
            sz = os.path.getsize(fp)
            if rel_p != "UI/backend-adapter.js" and not rel_p.endswith(".json") and rel_p in cached_hashes and cached_hashes[rel_p][0] == sz:
                sha = cached_hashes[rel_p][1]
            else:
                sha = hashlib.sha256(open(fp, "rb").read()).hexdigest()
            manifest_files.append({"p": rel_p, "s": sz, "h": sha})

    manifest_files.sort(key=lambda x: x["p"])
    manifest_obj = {
        "version": int(ota_version),
        "name": f"nh-{int(ota_version)}",
        "base": f"{http_url}/gamedata_emu/nh-ota/releases/1.0.0/",
        "files": manifest_files,
    }
    manifest_bytes = json.dumps(manifest_obj, separators=(",", ":")).encode("utf-8")

    for dst in [
        os.path.join(PROJ_DIR, "public", "gamedata", "manifest.json"),
        os.path.join(PROJ_DIR, "public", "ninja", "gamedata", "manifest.json"),
        os.path.join(EMU_OTA_DIR, "installed.json"),
        os.path.join(PROJ_DIR, "gamedata", "manifest.json"),
    ]:
        os.makedirs(os.path.dirname(dst), exist_ok=True)
        open(dst, "wb").write(manifest_bytes)
    print(f"  [OK] Updated OTA manifests -> version={ota_version}, base={manifest_obj['base']}")
    return ba_bytes


def patch_axml_cleartext(axml_bytes: bytes) -> bytes:
    """Lower targetSdkVersion 32 -> 27 in binary AndroidManifest.xml so Android allows both http:// and https://."""
    buf = bytearray(axml_bytes)
    min_pat = struct.pack("<HBBI", 8, 0, 0x10, 15)
    tar_pat = struct.pack("<HBBI", 8, 0, 0x10, 32)
    m_idx = buf.find(min_pat)
    if m_idx > 0:
        t_idx = buf.find(tar_pat, m_idx)
        if t_idx == m_idx + 20:
            buf[t_idx:t_idx + 8] = struct.pack("<HBBI", 8, 0, 0x10, 27)
            print("  [OK] Patched AndroidManifest.xml targetSdkVersion=27 (HTTP & HTTPS cleartext enabled)")
    return bytes(buf)


def patch_libcocos2djs_so(so_bytes: bytes, http_url: str, host_with_port: str) -> bytes:
    orig_len = len(so_bytes)
    buf = bytearray(so_bytes)

    def fit_bytes(candidate: str, max_len: int, fallback: str = "/") -> bytes:
        b = candidate.encode("utf-8")
        if len(b) <= max_len:
            return b
        fb = fallback.encode("utf-8")
        return fb[:max_len]

    def replace_c_string(old_bytes: bytes, new_str: str, fallback: str = "/"):
        new_bytes = fit_bytes(new_str, len(old_bytes), fallback)
        padded = new_bytes + (b"\x00" * (len(old_bytes) - len(new_bytes)))
        count = 0
        start = 0
        while True:
            idx = buf.find(old_bytes + b"\x00", start)
            if idx == -1:
                break
            if idx == 0 or buf[idx - 1] == 0:
                buf[idx:idx + len(old_bytes)] = padded
                count += 1
            start = idx + len(old_bytes) + 1
        return count

    hits = 0
    hits += replace_c_string(b"https://heroeslegends.web.id/", f"{http_url}/", "http://127.0.0.1/")
    hits += replace_c_string(b"https://heroeslegends.web.id/heroes/mobilegame.jpg", f"{http_url}/images/mobilegame.jpg", "http://127.0.0.1/mobilegame.jpg")
    hits += replace_c_string(
        b"central.redgamestudio.com:9001/game/isUpdateLytoByChannel?channelID=99104&sign=0",
        f"{host_with_port}/game/isUpdateLytoByChannel?channelID=99104&sign=0",
        "127.0.0.1/game/isUpdateLytoByChannel",
    )
    hits += replace_c_string(
        b"central.redgamestudio.com:9001/game/isUpdateLytoByChannel?channelID=99066&sign=0",
        f"{host_with_port}/game/isUpdateLytoByChannel?channelID=99066&sign=0",
        "127.0.0.1/game/isUpdateLytoByChannel",
    )
    hits += replace_c_string(b"https://redgamestudio.com/landing/", f"{http_url}/", "http://127.0.0.1/")
    hits += replace_c_string(b"http://mobilegameupdate.net/landing/", f"{http_url}/", "http://127.0.0.1/")

    for m in list(re.finditer(rb"https?://(?:redgamestudio\.com|mobilegameupdate\.net)/images/[a-zA-Z0-9_/\-]+/[\w]+\.jpg\x00", bytes(buf))):
        old_s = m.group(0)[:-1]
        hits += replace_c_string(old_s, f"{http_url}/images/mobilegame.jpg", "http://127.0.0.1/mobilegame.jpg")

    assert len(buf) == orig_len, "libcocos2djs.so size changed!"
    print(f"  [OK] Patched {hits} C strings in libcocos2djs.so")
    return bytes(buf)


def build_patched_classes_dex(orig_dex_bytes: bytes, http_url: str, domain_only: str) -> bytes:
    os.makedirs(WORK_DIR, exist_ok=True)
    cache_key = hashlib.sha256(f"{http_url}|{domain_only}".encode("utf-8")).hexdigest()[:16]
    cached_dex = os.path.join(WORK_DIR, f"classes_{cache_key}.dex")
    if os.path.isfile(cached_dex):
        data = open(cached_dex, "rb").read()
        print(f"  [OK] Reused cached classes.dex for {http_url} ({len(data)} bytes)")
        return data

    baksmali = os.path.join(PROJ_DIR, "tools", "baksmali.jar")
    smali = os.path.join(PROJ_DIR, "tools", "smali.jar")
    assert os.path.isfile(baksmali) and os.path.isfile(smali), "Missing tools/baksmali.jar or tools/smali.jar"

    smali_dir = os.path.join(WORK_DIR, "smali_tmp")
    if os.path.exists(smali_dir):
        shutil.rmtree(smali_dir)
    in_dex = os.path.join(WORK_DIR, "classes_orig.dex")
    open(in_dex, "wb").write(orig_dex_bytes)

    subprocess.run(["java", "-jar", baksmali, "d", in_dex, "-o", smali_dir], check=True)

    # 1. DataActivity.smali fallback manifest URL
    da_path = os.path.join(smali_dir, "com", "nh", "data", "DataActivity.smali")
    da_txt = open(da_path, encoding="utf-8").read()
    da_txt = da_txt.replace(
        "https://game1.heroeslegends.web.id/gamedata/manifest.json",
        f"{http_url}/gamedata/manifest.json",
    )
    open(da_path, "w", encoding="utf-8").write(da_txt)

    # 2. MyWebView$1.smali
    mw_path = os.path.join(smali_dir, "com", "tips", "learning", "colors", "MyWebView$1.smali")
    mw_txt = open(mw_path, encoding="utf-8").read()
    mw_txt = mw_txt.replace("http://redgamestudio.com/apps?t=", f"{http_url}/?t=")
    open(mw_path, "w", encoding="utf-8").write(mw_txt)

    # 3. MyGame.smali & ChannelCall.smali
    for fn in ["MyGame.smali", "ChannelCall.smali"]:
        fp = os.path.join(smali_dir, "com", "tips", "learning", "colors", fn)
        txt = open(fp, encoding="utf-8").read()
        txt = txt.replace("https://www.facebook.com/NinjaHeroesMobile", f"{http_url}/")
        open(fp, "w", encoding="utf-8").write(txt)

    # 4. ChannelCall.openURL & NativeCall.toUpdateClient external redirect guard
    url_rewrite_smali = (
        f'    const-string v0, "{domain_only}"\n'
        "    invoke-virtual {p0, v0}, Ljava/lang/String;->contains(Ljava/lang/CharSequence;)Z\n"
        "    move-result v0\n"
        "    if-nez v0, :cond_nh_ok\n"
        f'    const-string p0, "{http_url}/"\n'
        "    :cond_nh_ok\n"
    )
    for fn, method_hdr in [
        ("ChannelCall.smali", ".method public static openURL(Ljava/lang/String;)V"),
        ("NativeCall.smali", ".method public static toUpdateClient(Ljava/lang/String;)V"),
    ]:
        fp = os.path.join(smali_dir, "com", "tips", "learning", "colors", fn)
        txt = open(fp, encoding="utf-8").read()
        idx = txt.index(method_hdr)
        end_idx = txt.index(".end method", idx)
        method_body = txt[idx:end_idx]
        target_line = "    new-instance v0, Landroid/content/Intent;"
        patched_body = method_body.replace(target_line, url_rewrite_smali + target_line, 1)
        txt = txt[:idx] + patched_body + txt[end_idx:]
        open(fp, "w", encoding="utf-8").write(txt)

    subprocess.run(["java", "-jar", smali, "a", smali_dir, "-o", cached_dex], check=True)
    shutil.rmtree(smali_dir, ignore_errors=True)
    data = open(cached_dex, "rb").read()
    print(f"  [OK] Built patched classes.dex ({len(data)} bytes)")
    return data


def build_fallback_table_stub(table_name: str, ota_table_path: str, orig_stub_text: str) -> bytes:
    ota_txt = open(ota_table_path, "r", encoding="utf-8").read()
    m = re.search(r'(__NH_GAME_DATA\["' + re.escape(table_name) + r'"\]\s*=\s*\[.*\])\s*;?', ota_txt, re.S)
    if not m:
        return orig_stub_text.encode("utf-8")
    populated_assign = m.group(1) + ";"
    target_empty = f'__NH_GAME_DATA["{table_name}"] = [];'
    if target_empty not in orig_stub_text:
        return orig_stub_text.encode("utf-8")
    return orig_stub_text.replace(target_empty, populated_assign, 1).encode("utf-8")


def build_and_sign_apk(protocol: str, domain_only: str, http_port: int, ws_host: str, ws_port: int, latest_ba_bytes: bytes):
    assert os.path.isfile(SRC_APK), f"Base APK not found: {SRC_APK}"
    http_url = build_http_url(protocol, domain_only, http_port)
    host_with_port = build_host_with_port(protocol, domain_only, http_port)

    os.makedirs(WORK_DIR, exist_ok=True)
    unsigned_apk = os.path.join(WORK_DIR, "unsigned_endpoint.apk")
    aligned_apk = os.path.join(WORK_DIR, "aligned_endpoint.apk")

    with zipfile.ZipFile(SRC_APK, "r") as zin:
        patched_axml = patch_axml_cleartext(zin.read("AndroidManifest.xml"))
        patched_dex = build_patched_classes_dex(zin.read("classes.dex"), http_url, domain_only)
        patched_so = patch_libcocos2djs_so(zin.read("lib/arm64-v8a/libcocos2djs.so"), http_url, host_with_port)

        tba_apk_bytes = patch_adapter_js_text(
            zin.read("assets/UI/tables/backend-adapter.js").decode("utf-8"),
            http_url, ws_host, ws_port,
        ).encode("utf-8")
        rr_bytes = patch_recovered_runtime_text(
            zin.read("assets/UI/recovered-runtime.js").decode("utf-8"),
            protocol, host_with_port, http_url, ws_host, ws_port,
        ).encode("utf-8")

        version_bytes = json.dumps({
            "v": "1.1.3",
            "c": host_with_port,
            "s": ws_host,
            "ch": "108",
            "d": "false",
        }).encode("utf-8")

        nh_data_cfg_bytes = json.dumps({
            "manifest": f"{http_url}/gamedata/manifest.json",
        }, indent=2).encode("utf-8") + b"\n"

        # Loader stub checks that downloaded OTA backend-adapter.js matches current endpoint `http_url`
        loader_adapter_bytes = (
            "// Loader adapter dinamis: hanya pakai salinan OTA jika cocok dengan endpoint aktif APK ini\n"
            "(function NH_ADAPTER_LOADER() {\n"
            "    function say(m) { try { if (typeof log === 'function') log('NH_ADAPTER_LOADER ' + m); } catch (e) { } }\n"
            "    var used = false;\n"
            "    try {\n"
            "        var fu = cc.FileUtils.getInstance(), root = String(fu.getWritablePath());\n"
            "        if (root.charAt(root.length - 1) !== '/') root += '/';\n"
            "        var path = root + 'nh-ota/releases/1.0.0/UI/backend-adapter.js';\n"
            "        if (fu.isFileExist(path)) {\n"
            "            var txt = String(fu.getStringFromFile(path) || '');\n"
            f"            if (txt.indexOf({json.dumps(http_url)}) !== -1 && txt.indexOf('__nhAuthPreserveCase') !== -1) {{\n"
            "                say('pakai salinan OTA valid untuk ' + " + json.dumps(http_url) + ");\n"
            "                require(path);\n"
            "                used = true;\n"
            "            } else {\n"
            "                say('endpoint berubah, pakai adapter bawaan APK terbaru');\n"
            "            }\n"
            "        }\n"
            "    } catch (e) { say('fallback ke APK adapter: ' + e); }\n"
            "    if (!used) require('UI/backend-adapter.apk.js');\n"
            "})();\n"
        ).encode("utf-8")
        verify_js_syntax_if_node(loader_adapter_bytes, "assets/UI/backend-adapter.js")

        with zipfile.ZipFile(unsigned_apk, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=6) as zout:
            for item in zin.infolist():
                fn = item.filename
                if fn.startswith("META-INF/"):
                    continue
                raw = zin.read(fn)
                comp_type = zipfile.ZIP_STORED if fn == "resources.arsc" or fn.endswith((".so", ".mp3")) else item.compress_type

                if fn == "AndroidManifest.xml":
                    raw = patched_axml
                elif fn == "classes.dex":
                    raw = patched_dex
                elif fn == "lib/arm64-v8a/libcocos2djs.so":
                    raw = patched_so
                    comp_type = item.compress_type
                elif fn == "assets/VERSION":
                    raw = version_bytes
                    comp_type = zipfile.ZIP_DEFLATED
                elif fn == "assets/nh_data_config.json":
                    raw = nh_data_cfg_bytes
                    comp_type = zipfile.ZIP_DEFLATED
                elif fn == "assets/UI/backend-adapter.js":
                    raw = loader_adapter_bytes
                    comp_type = zipfile.ZIP_DEFLATED
                elif fn == "assets/UI/backend-adapter.apk.js":
                    raw = latest_ba_bytes
                    comp_type = zipfile.ZIP_DEFLATED
                elif fn == "assets/UI/tables/backend-adapter.js":
                    raw = tba_apk_bytes
                    comp_type = zipfile.ZIP_DEFLATED
                elif fn == "assets/UI/recovered-runtime.js":
                    raw = rr_bytes
                    comp_type = zipfile.ZIP_DEFLATED
                elif fn.startswith("assets/UI/tables/") and fn.endswith(".js") and fn != "assets/UI/tables/backend-adapter.js":
                    t_name = os.path.splitext(os.path.basename(fn))[0]
                    ota_tbl = os.path.join(EMU_REL_DIR, "UI", "tables", f"{t_name}.js")
                    if os.path.isfile(ota_tbl):
                        raw = build_fallback_table_stub(t_name, ota_tbl, raw.decode("utf-8"))
                        comp_type = zipfile.ZIP_DEFLATED

                new_info = zipfile.ZipInfo(filename=fn, date_time=item.date_time)
                new_info.compress_type = comp_type
                new_info.external_attr = item.external_attr
                new_info.create_system = item.create_system
                zout.writestr(new_info, raw)

    cands_za = glob.glob(r"C:\Users\Administrator\AppData\Local\Android\Sdk\build-tools\*\zipalign.exe")
    cands_as = glob.glob(r"C:\Users\Administrator\AppData\Local\Android\Sdk\build-tools\*\apksigner.bat")
    assert cands_za and cands_as, "Android SDK build-tools (zipalign/apksigner) not found!"
    zipalign = sorted(cands_za)[-1]
    apksigner = sorted(cands_as)[-1]
    keystore = os.path.join(PROJ_DIR, "debug.keystore")

    if os.path.exists(aligned_apk):
        os.remove(aligned_apk)
    subprocess.run([zipalign, "-f", "-p", "4", unsigned_apk, aligned_apk], check=True)

    os.makedirs(os.path.dirname(OUT_PUBLIC_APK), exist_ok=True)
    subprocess.run([
        apksigner, "sign",
        "--ks", keystore,
        "--ks-pass", "pass:android",
        "--key-pass", "pass:android",
        "--v1-signing-enabled", "true",
        "--v2-signing-enabled", "true",
        "--out", OUT_PUBLIC_APK,
        aligned_apk,
    ], check=True)
    idsig = OUT_PUBLIC_APK + ".idsig"
    if os.path.exists(idsig):
        os.remove(idsig)

    shutil.copy2(OUT_PUBLIC_APK, OUT_ROOT_APK)
    os.remove(unsigned_apk)
    os.remove(aligned_apk)

    # Split into <80MB chunks (.part00, .part01) so /download & GitHub stay synced
    for old_part in glob.glob(os.path.join(PROJ_DIR, "public", "download", "OkkaNHNE-Private.apk.part*")):
        os.remove(old_part)
    apk_data = open(OUT_PUBLIC_APK, "rb").read()
    chunk_size = 75 * 1024 * 1024
    for idx, offset in enumerate(range(0, len(apk_data), chunk_size)):
        part_path = os.path.join(PROJ_DIR, "public", "download", f"OkkaNHNE-Private.apk.part{idx:02d}")
        open(part_path, "wb").write(apk_data[offset:offset + chunk_size])

    print(f"  [OK] Signed & split OkkaNHNE-Private.apk ({len(apk_data) / 1024 / 1024:.2f} MB) for {http_url} (WS {ws_host}:{ws_port})")


def apply_endpoint(mode: str, protocol: str, domain: str, http_port: int, ws_host: str, ws_port: int, use_ws_proxy: bool, build_apk: bool) -> dict:
    if mode == "local" and (not domain or domain in ("auto", "localhost", "127.0.0.1")):
        domain = detect_lan_ip()
    domain_only = re.sub(r"^https?://", "", str(domain).strip(), flags=re.I).split("/")[0].split(":")[0]
    ws_host_clean = re.sub(r"^wss?://", "", str(ws_host or domain_only).strip(), flags=re.I).split("/")[0].split(":")[0] or domain_only
    http_url = build_http_url(protocol, domain_only, http_port)
    next_ver = load_current_ota_version() + 1

    print(f"=== Applying Endpoint [{mode.upper()}]: HTTP={http_url} | WS={ws_host_clean}:{ws_port} | OTA=v{next_ver} ===")
    cfg = {
        "mode": mode,
        "protocol": "https" if str(protocol).lower() == "https" else "http",
        "domain": domain_only,
        "http_port": int(http_port),
        "http_url": http_url,
        "ws_host": ws_host_clean,
        "ws_port": int(ws_port),
        "use_ws_proxy": bool(use_ws_proxy),
        "ota_version": next_ver,
        "apk_built_for": http_url if build_apk else None,
        "updated_at": datetime.datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
    }
    if not build_apk and os.path.isfile(ENDPOINT_CFG_PATH):
        try:
            prev = json.loads(open(ENDPOINT_CFG_PATH, encoding="utf-8").read())
            cfg["apk_built_for"] = prev.get("apk_built_for")
        except Exception:
            pass

    os.makedirs(os.path.dirname(ENDPOINT_CFG_PATH), exist_ok=True)
    open(ENDPOINT_CFG_PATH, "w", encoding="utf-8", newline="\n").write(json.dumps(cfg, indent=2))
    open(LAST_IP_PATH, "w", encoding="utf-8").write(ws_host_clean)

    update_env_file(http_url, ws_host_clean, int(ws_port), bool(use_ws_proxy))
    update_database_servers(ws_host_clean, int(ws_port))
    latest_ba_bytes = sync_ota_and_manifests(http_url, ws_host_clean, int(ws_port), next_ver)

    if build_apk:
        build_and_sign_apk(cfg["protocol"], domain_only, int(http_port), ws_host_clean, int(ws_port), latest_ba_bytes)

    return cfg


def main():
    p = argparse.ArgumentParser(description="Ninja Heroes Endpoint & Hosting Manager")
    p.add_argument("--detect-ip", action="store_true", help="Print detected local LAN IP and exit")
    p.add_argument("--mode", choices=["local", "hosting"], default="local")
    p.add_argument("--protocol", choices=["http", "https"], default="http")
    p.add_argument("--domain", default="auto", help="Domain or LAN IP (use 'auto' to auto-detect LAN IP)")
    p.add_argument("--http-port", type=int, default=80)
    p.add_argument("--ws-host", default="", help="WebSocket host (defaults to --domain)")
    p.add_argument("--ws-port", type=int, default=8080)
    p.add_argument("--ws-proxy", action="store_true", help="True if cPanel/LiteSpeed proxies /nadsocket on port 80")
    p.add_argument("--build-apk", action="store_true", help="Also rebuild & sign OkkaNHNE-Private.apk for this endpoint")
    args = p.parse_args()

    if args.detect_ip:
        print(detect_lan_ip())
        return

    res = apply_endpoint(
        mode=args.mode,
        protocol=args.protocol,
        domain=args.domain,
        http_port=args.http_port,
        ws_host=args.ws_host,
        ws_port=args.ws_port,
        use_ws_proxy=args.ws_proxy,
        build_apk=args.build_apk,
    )
    print(json.dumps({"ok": True, "config": res}))


if __name__ == "__main__":
    main()

