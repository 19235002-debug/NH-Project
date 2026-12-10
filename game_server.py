#!/usr/bin/env python3
"""
Ninja Heroes / Heroes Legend Local WebSocket Game Server
Listens on 0.0.0.0:8080 with endpoint /nadsocket
Connects to MySQL `ninja_heroes` and serves player data to the Cocos2d-x game client.
"""

import sys
import os

# Vendorized pure-python modules (pymysql, websockets)
_base_dir = os.path.dirname(os.path.abspath(__file__))
_vendor_dir = os.path.join(_base_dir, 'py_modules')
if os.path.exists(_vendor_dir) and _vendor_dir not in sys.path:
    sys.path.insert(0, _vendor_dir)

import asyncio
import json
import time
import datetime
import re
import pymysql

try:
    from websockets.asyncio.server import serve
except ImportError:
    from websockets.server import serve
import websockets

# Environment & Database config
def load_env():
    env_file = os.path.join(os.path.dirname(os.path.abspath(__file__)), '.env')
    if os.path.exists(env_file):
        with open(env_file, 'r', encoding='utf-8') as f:
            for line in f:
                line = line.strip()
                if line and not line.startswith('#') and '=' in line:
                    k, v = line.split('=', 1)
                    k = k.strip()
                    v = v.strip().strip('"\'')
                    if k not in os.environ:
                        os.environ[k] = v

load_env()

DB_HOST = os.environ.get('DB_HOST', '127.0.0.1')
if DB_HOST == 'localhost':
    DB_HOST = '127.0.0.1'
DB_PORT = int(os.environ.get('DB_PORT', 3306))
DB_USER = os.environ.get('DB_USERNAME', 'root')
DB_PASS = os.environ.get('DB_PASSWORD', '')
DB_NAME = os.environ.get('DB_DATABASE', 'ninja_heroes')
WS_PORT = int(os.environ.get('GAME_WS_PORT', 8080))

def get_db():
    return pymysql.connect(
        host=DB_HOST,
        port=DB_PORT,
        user=DB_USER,
        password=DB_PASS,
        database=DB_NAME,
        cursorclass=pymysql.cursors.DictCursor,
        autocommit=True
    )

def now_ms():
    return int(time.time() * 1000)

WIB_TZ = datetime.timezone(datetime.timedelta(hours=7))

def now_wib():
    return datetime.datetime.now(WIB_TZ)

def today_wib_str():
    return now_wib().strftime("%Y-%m-%d")

def get_ramen_stamina_slot():
    """Return active GMT+7 Ramen Stamina claim window key (`12:00-14:00` or `18:00-20:00` WIB), else None."""
    dt = now_wib()
    d_str = dt.strftime("%Y-%m-%d")
    if 12 <= dt.hour < 14:
        return f"{d_str}_12_14"
    if 18 <= dt.hour < 20:
        return f"{d_str}_18_20"
    return None

# Authentic VIP daily Ramen robbery limits from UI/tables/Vip.js (`times[1]`)
VIP_RAMEN_LIMIT = {
    0: 3, 1: 4, 2: 5, 3: 6, 4: 7, 5: 8,
    6: 9, 7: 9, 8: 10, 9: 10, 10: 10, 11: 10, 12: 10
}

# Authentic main-thread stage lists per chapter from UI/tables/Adventure.js
CHAPTER_MAIN_STAGES = {
    1: list(range(1, 7)),    # Ch 1 Konoha Village: 6 stages
    2: list(range(1, 15)),   # Ch 2 Waves Kingdom: 14 main stages (16 total)
    3: list(range(1, 26)),   # Ch 3 Konoha Forest: 25 main stages (28 total)
    4: list(range(1, 26)),   # Ch 4 Konoha Windmill: 25 main stages (29 total)
    5: list(range(1, 30)),   # Ch 5 Intermediate Ninja Trial: 29 main stages (33 total)
    6: list(range(1, 22)),   # Ch 6 Valley of the End: 21 main stages (25 total)
    7: list(range(1, 24)),   # Ch 7 Sand Kingdom: 23 main stages (27 total)
    8: list(range(1, 29)),   # Ch 8 Hidden Rain Village: 28 main stages (32 total)
    9: list(range(1, 34)),   # Ch 9 Five Kages Meeting: 33 main stages (37 total)
    10: list(range(1, 41)),  # Ch 10 Turtle Island: 40 main stages (44 total)
    11: list(range(1, 41)),  # Ch 11 Great Ninja War: 40 main stages (45 total)
    12: list(range(1, 36)),  # Ch 12 World Tree: 35 main stages (40 total)
    13: list(range(1, 25)),  # Ch 13 New Konoha: 24 main stages (28 total)
    14: list(range(1, 29)),  # Ch 14 God Tree Wasteland: 28 main stages (32 total)
    15: list(range(1, 29)),  # Ch 15 Invasi Otsutsuki: 28 main stages (32 total)
}

ADVENTURE_BY_ID = {}
ADVENTURE_BY_STAGE = {}
ROLE_BY_ID = {}
SKILL_BY_ID = {}
NINJUTSU_BY_QUALITY = {}
SUMMON_BY_QUALITY = {}
RECRUIT_LIST_BY_TYPE = {1: [], 2: []}
MATERIAL_BY_ID = {}
HELPER_NINJA_POOL = []

def _load_json_table_file(filename):
    base_dir = os.path.dirname(os.path.abspath(__file__))
    candidates = [
        os.path.join(base_dir, "public", "gamedata_emu", "nh-ota", "releases", "1.0.0", "UI", "tables", filename),
        os.path.join(base_dir, "gamedata", "files", "UI", "tables", filename),
    ]
    for path in candidates:
        if os.path.exists(path):
            try:
                raw = open(path, "r", encoding="utf-8", errors="replace").read()
                idx = raw.find("[{")
                if idx != -1:
                    arr, _ = json.JSONDecoder().raw_decode(raw[idx:])
                    return arr
            except Exception as eTbl:
                print(f"[i] Note loading {filename} ({path}): {eTbl}", flush=True)
    return []

def _load_adventure_table():
    for row in _load_json_table_file("Adventure.js"):
        rid = int(row.get("id") or 0)
        rtype = int(row.get("type") or 1)
        rch = int(row.get("chapter") or 1)
        rst = int(row.get("stage") or 1)
        if rid > 0:
            ADVENTURE_BY_ID[rid] = row
        ADVENTURE_BY_STAGE[(rtype, rch, rst)] = row

    for row in _load_json_table_file("Role.js"):
        rid = int(row.get("id") or 0)
        if rid > 0:
            ROLE_BY_ID[rid] = row
            rq = int(row.get("quality") or 0)
            if 3 <= rq <= 7 and rid <= 180 and row.get("alt"):
                HELPER_NINJA_POOL.append(rid)

    for row in _load_json_table_file("Recruit.js"):
        rtype = int(row.get("type") or 0)
        if rtype in (1, 2):
            RECRUIT_LIST_BY_TYPE[rtype].append(row)

    for row in _load_json_table_file("Material.js"):
        mid = int(row.get("id") or 0)
        if mid > 0:
            MATERIAL_BY_ID[mid] = row

    for row in _load_json_table_file("Skill.js"):
        sid = int(row.get("id") or 0)
        if sid > 0:
            SKILL_BY_ID[sid] = row
            s_type = int(row.get("type") if row.get("type") is not None else -1)
            s_qual = int(row.get("quality") or 0)
            if s_type == 0 and row.get("icon") and 1001 <= sid <= 1350 and 1 <= s_qual <= 8:
                NINJUTSU_BY_QUALITY.setdefault(s_qual, []).append(sid)
            elif s_type == 1 and row.get("imgTls") and 1 <= s_qual <= 8:
                SUMMON_BY_QUALITY.setdefault(s_qual, []).append(sid)

def get_role_starter_skills(ninja_id, fallback_spec_id=0):
    """Return (ninjutsu_sid, summon_sid, biju_sid) from authentic Role.js `skill` string."""
    role_tbl = ROLE_BY_ID.get(int(ninja_id or 0)) or {}
    raw_parts = [int(p.strip()) for p in str(role_tbl.get("skill") or "").split("|") if p.strip().isdigit()]
    if not raw_parts and fallback_spec_id and int(fallback_spec_id) > 0:
        raw_parts = [int(fallback_spec_id)]
    nin_sid = 0
    sum_sid = 0
    biju_sid = 0
    for sid in raw_parts:
        s_type = int((SKILL_BY_ID.get(sid) or {}).get("type", 0))
        if s_type == 1:
            if sum_sid == 0:
                sum_sid = sid
        elif s_type == 3:
            if biju_sid == 0:
                biju_sid = sid
        else:
            if nin_sid == 0:
                nin_sid = sid
    return nin_sid, sum_sid, biju_sid

def roll_school_skill(school_cat, study_type, exclude_sids=None):
    """Roll strictly separated Ninjutsu (type=0) vs Summon School (type=1 with imgTls) skill IDs."""
    excl = set(int(x) for x in (exclude_sids or []) if int(x or 0) > 0)
    if int(school_cat or 0) == 1:
        # Summon School (Building 5 - TongLingXueYuanScene): ONLY type==1 skills with imgTls!
        if int(study_type or 0) == 0:
            # Basic Train (free 1/1 or 98 Gold): D..S (1..5)
            q_weights = [(1, 32), (2, 28), (3, 22), (4, 13), (5, 5)]
        else:
            # Advanced Train (298 Gold): B..SSS (3..7) matching banner "Acquire Grade B to Grade SS/SSS Summon Jutsu"
            q_weights = [(3, 35), (4, 30), (5, 20), (6, 12), (7, 3)]
        pool_map = SUMMON_BY_QUALITY
        default_sid = 1112
    else:
        # Ninjutsu School (Building 2 - NinJaSchoolScene): ONLY type==0 normal Ninjutsu skills!
        if int(study_type or 0) == 0:
            # Scroll Train (free 5/5 or 30,000 Silver): D..B (1..3)
            q_weights = [(1, 45), (2, 45), (3, 10)]
        else:
            # Advanced Train (50 Gold): C..UR (2..8)
            q_weights = [(2, 28), (3, 28), (4, 20), (5, 13), (6, 7), (7, 3), (8, 1)]
        pool_map = NINJUTSU_BY_QUALITY
        default_sid = 1007

    # Weighted quality pick
    valid_qw = [(q, w) for q, w in q_weights if pool_map.get(q)]
    if valid_qw:
        total_w = sum(w for _, w in valid_qw)
        r_pick = random.uniform(0, total_w)
        upto = 0.0
        chosen_q = valid_qw[0][0]
        for q, w in valid_qw:
            upto += w
            if r_pick <= upto:
                chosen_q = q
                break
        candidates = [sid for sid in pool_map.get(chosen_q, []) if sid not in excl]
        if candidates:
            return random.choice(candidates)
        # Fallback across all allowed qualities in this tier
        all_tier = [sid for q, _ in valid_qw for sid in pool_map.get(q, []) if sid not in excl]
        if all_tier:
            return random.choice(all_tier)
        any_tier = [sid for q, _ in valid_qw for sid in pool_map.get(q, [])]
        if any_tier:
            return random.choice(any_tier)
    return default_sid

def is_offensive_attack_skill(sid):
    s_row = SKILL_BY_ID.get(int(sid or 0))
    if not s_row:
        return int(sid or 0) == 2000
    return (
        int(s_row.get("when") if s_row.get("when") is not None else -1) == 2
        and bool(s_row.get("hpHurtB"))
        and bool(s_row.get("timelineAHit"))
        and bool(s_row.get("timelineB"))
    )

_load_adventure_table()

# Authentic Specialization Point (SP) gain & star-upgrade cost tables from UI/tables/QualityRef.js
QUALITY_REF_SP = {
    1: [1, 2, 2, 3],
    2: [4, 7, 10, 13],
    3: [16, 28, 40, 52],
    4: [64, 110, 155, 200],
    5: [250, 430, 620, 810],
    6: [1000, 1750, 2500, 3250],
    7: [4000, 6000, 8000, 10000],
    8: [4000, 6000, 8000, 10000],
    9: [8000, 12000, 16000, 20000],
}

QUALITY_REF_SPV = {
    1: [0, 1, 2, 2],
    2: [3, 4, 7, 10],
    3: [13, 16, 28, 40],
    4: [52, 64, 110, 155],
    5: [200, 250, 430, 620],
    6: [810, 1000, 1750, 2500],
    7: [3250, 4000, 6000, 8000],
    8: [3250, 4000, 6000, 8000],
    9: [8000, 12000, 16000, 20000],
}

# Authentic Star Point (`points`) & Upgrade Threshold (`upVals`) tables from UI/tables/QualityRef.js
QUALITY_REF_POINTS = {
    1: [1, 2, 2, 3, 3],
    2: [4, 6, 9, 11, 14],
    3: [16, 25, 35, 44, 54],
    4: [64, 90, 125, 165, 205],
    5: [250, 420, 590, 760, 830],
    6: [1000, 1600, 2200, 2800, 3400],
    7: [4000, 6000, 8000, 10000, 12000],
    8: [4000, 6000, 8000, 10000, 12000],
}

QUALITY_REF_UPVALS = {
    1: [0, 1, 2, 2, 3],
    2: [3, 4, 6, 9, 11],
    3: [14, 16, 25, 35, 44],
    4: [54, 64, 90, 125, 165],
    5: [205, 250, 420, 590, 760],
    6: [830, 1000, 1600, 2200, 2800],
    7: [3400, 4000, 6000, 8000, 10000],
    8: [3400, 4000, 6000, 8000, 10000],
}

# Ninja Merge (`mergeHero`) costs & upgrade chances from UI/tables/QualityRef.js
QUALITY_MERGE_RULES = {
    1: {"silver": 100000, "gold": 0, "rate": 30},
    2: {"silver": 150000, "gold": 0, "rate": 29},
    3: {"silver": 250000, "gold": 0, "rate": 27},
    4: {"silver": 350000, "gold": 0, "rate": 25},
    5: {"silver": 500000, "gold": 0, "rate": 22},
    6: {"silver": 0, "gold": 150, "rate": 20},
    7: {"silver": 0, "gold": 200, "rate": 15},
}

# Soul Fusion caps from Const.js (`MAX_QUALITY_LV = "20|20|20|25|25|30|30|30"`)
MAX_SOUL_FUSION_BY_QUALITY = {1: 20, 2: 20, 3: 20, 4: 25, 5: 25, 6: 30, 7: 30, 8: 30}

# Laboratory Skill Transfer gold cost by skill quality (Building 8 `funcCost`)
LAB_SKILL_TRANSFER_GOLD = {1: 0, 2: 5, 3: 10, 4: 30, 5: 100, 6: 200, 7: 500, 8: 1000, 9: 1000}

# Client `laboratoryRules`: D..SS (`quality 1..6`) advance 1 color + 4 stars (`slv` max 9); SSS..UR (`7..8`) max 4 stars (`slv` max 4)
LABORATORY_RULES = {
    "gradeCaps": [9, 9, 9, 9, 9, 9, 4, 4],
    "maximumDonors": 10,
}

LEVEL_RXP_LIST = []
def _load_level_table():
    global LEVEL_RXP_LIST
    base_dir = os.path.dirname(os.path.abspath(__file__))
    candidates = [
        os.path.join(base_dir, "public", "gamedata_emu", "nh-ota", "releases", "1.0.0", "UI", "tables", "Level.js"),
        os.path.join(base_dir, "gamedata", "files", "UI", "tables", "Level.js"),
    ]
    for c_path in candidates:
        if os.path.isfile(c_path):
            try:
                with open(c_path, "r", encoding="utf-8") as f:
                    raw = f.read()
                body = raw.split("=", 1)[1].split("//NH_END")[0].strip().rstrip(";")
                rows = json.loads(body)
                LEVEL_RXP_LIST = [max(0, int(r.get("rxp") or 0)) for r in rows]
                break
            except Exception as eLv:
                print(f"[!] Note loading Level.js: {eLv}", flush=True)
    if not LEVEL_RXP_LIST:
        LEVEL_RXP_LIST = [0] + [max(100, i * 100) for i in range(1, 155)]

_load_level_table()

def get_level_rxp_req(lv):
    idx = max(0, int(lv or 1))
    if idx < len(LEVEL_RXP_LIST):
        return max(100, int(LEVEL_RXP_LIST[idx] or (idx * 100)))
    return max(100, idx * 1000)

def calc_hero_whole_exp(lv, rxp):
    """Exact match to `RoleData.prototype.getWholeExp` (`__nh_make_805`)."""
    h_lv = max(1, int(lv or 1))
    total = max(0, int(rxp or 0))
    limit = min(h_lv, len(LEVEL_RXP_LIST))
    for i in range(limit):
        total += int(LEVEL_RXP_LIST[i] or 0)
    return int(total)

def calc_hero_whole_star_point(base_q, slv, qlv):
    """Exact match to `RoleData.prototype.getWholeStarPoint` (`__nh_make_806`)."""
    q = max(1, min(8, int(base_q or 1)))
    s = max(0, int(slv or 0))
    f = max(0, int(qlv or 0))
    base_pts = QUALITY_REF_POINTS.get(q, QUALITY_REF_POINTS[1])
    qlv_pts = f * int(base_pts[0])
    eff_q = min(8, q + (s // 5))
    eff_pts = QUALITY_REF_POINTS.get(eff_q, base_pts)
    return int(eff_pts[s % 5]) + int(qlv_pts)

def get_hero_grade_cap(base_q):
    q = max(1, min(8, int(base_q or 1)))
    return 4 if q >= 7 else 9

def get_hero_pt_up_val(base_q, slv):
    """Exact match to `RoleData.prototype.getPtUpVals` (`__nh_make_816`) + `laboratoryRules`."""
    q = max(1, min(8, int(base_q or 1)))
    s = max(0, int(slv or 0))
    if s >= get_hero_grade_cap(q):
        return 0
    next_s = s + 1
    ref_q = min(7, q + (next_s // 5))
    up_arr = QUALITY_REF_UPVALS.get(ref_q, QUALITY_REF_UPVALS[1])
    return int(up_arr[next_s % 5])

def apply_hero_exp_and_star_points(base_q, lv, rxp, slv, pt, add_exp, add_pt, max_lv=150):
    """Advances hero `lv`/`rxp` and `slv`/`pt` using authentic `Level.js` & `QualityRef.js` thresholds."""
    cur_lv = max(1, int(lv or 1))
    cur_rxp = max(0, int(rxp or 0)) + max(0, int(add_exp or 0))
    cap_lv = max(1, min(150, int(max_lv or 150)))

    while cur_lv < cap_lv:
        need_rxp = get_level_rxp_req(cur_lv)
        if cur_rxp >= need_rxp:
            cur_rxp -= need_rxp
            cur_lv += 1
        else:
            break
    if cur_lv >= 150:
        cur_lv = 150
        cur_rxp = 0
    elif cur_lv >= cap_lv:
        need_cap = get_level_rxp_req(cur_lv)
        if cur_rxp >= need_cap:
            cur_rxp = max(0, need_cap - 1)

    q = max(1, min(8, int(base_q or 1)))
    grade_cap = get_hero_grade_cap(q)
    cur_slv = max(0, int(slv or 0))
    cur_pt = max(0, int(pt or 0)) + max(0, int(add_pt or 0))

    while cur_slv < grade_cap:
        need_pt = get_hero_pt_up_val(q, cur_slv)
        if need_pt <= 0:
            break
        if cur_pt >= need_pt:
            cur_pt -= need_pt
            cur_slv += 1
        else:
            break
    if cur_slv >= grade_cap:
        cur_slv = grade_cap
        cur_pt = 0

    return cur_lv, cur_rxp, cur_slv, cur_pt

def parse_sstar_dict(raw_sstar):
    if not raw_sstar:
        return {}
    if isinstance(raw_sstar, dict):
        return {str(k): int(v or 0) for k, v in raw_sstar.items()}
    try:
        parsed = json.loads(raw_sstar)
        if isinstance(parsed, dict):
            return {str(k): int(v or 0) for k, v in parsed.items()}
    except Exception:
        pass
    return {}

def calc_jutsu_sp_gain(cur, skill_id, upgrade_steps=0):
    if not skill_id or int(skill_id) <= 0:
        return 0
    sk_tbl = SKILL_BY_ID.get(int(skill_id)) or {}
    if sk_tbl.get("quality"):
        base_q = max(1, min(8, int(sk_tbl.get("quality") or 2)))
    else:
        cur.execute("SELECT quality FROM master_jutsus WHERE id = %s LIMIT 1", (int(skill_id),))
        j_row = cur.fetchone()
        base_q = max(1, min(8, int((j_row or {}).get("quality") or 2)))
    steps = max(0, int(upgrade_steps or 0))
    eff_q = min(8, base_q + (steps // 4))
    eff_star = steps % 4
    sp_arr = QUALITY_REF_SP.get(eff_q, QUALITY_REF_SP[2])
    return int(sp_arr[min(3, eff_star)])

def load_or_init_adv_progress(cur, user):
    user_id = int(user.get("id") or 1)
    user_ch = max(1, min(15, int(user.get("map_chapter") or 1)))
    user_st = max(1, int(user.get("map_stage") or 1))
    raw_prog = user.get("adv_progress")
    if raw_prog:
        try:
            obj = json.loads(raw_prog)
            if isinstance(obj, dict) and isinstance(obj.get("adv"), list) and len(obj["adv"]) >= 1:
                adv_list = [[int(x) for x in ch_arr if int(x) > 0] for ch_arr in obj["adv"]]
                eadv_list = [[int(x) for x in ch_arr if int(x) > 0] for ch_arr in (obj.get("eadv") or [])]
                # Auto-unlock Hard chapter c whenever all Normal main-thread stages of chapter c are cleared
                dirty_eadv = False
                for idx_c, ch_done in enumerate(adv_list):
                    c_num = idx_c + 1
                    m_req = CHAPTER_MAIN_STAGES.get(c_num, list(range(1, 7)))
                    if all(ms in ch_done for ms in m_req):
                        while len(eadv_list) < c_num:
                            eadv_list.append([])
                            dirty_eadv = True
                if dirty_eadv:
                    try:
                        cur.execute("UPDATE users SET adv_progress = %s WHERE id = %s", (json.dumps({"adv": adv_list, "eadv": eadv_list}), user_id))
                    except Exception:
                        pass
                return adv_list, eadv_list
        except Exception:
            pass

    # Initialize strictly with ONLY unlocked chapters (len(adv_list) == user_ch) so future chapters remain Locked!
    adv_list = []
    for c in range(1, user_ch + 1):
        main_stages = CHAPTER_MAIN_STAGES.get(c, list(range(1, 7)))
        if c < user_ch:
            adv_list.append(list(main_stages))
        else:
            cleared_in_cur = [s for s in range(1, user_st) if s <= max(main_stages)]
            adv_list.append(cleared_in_cur)
    eadv_list = []
    for idx_c, ch_done in enumerate(adv_list):
        c_num = idx_c + 1
        m_req = CHAPTER_MAIN_STAGES.get(c_num, list(range(1, 7)))
        if all(ms in ch_done for ms in m_req):
            while len(eadv_list) < c_num:
                eadv_list.append([])
    try:
        cur.execute("UPDATE users SET adv_progress = %s WHERE id = %s", (json.dumps({"adv": adv_list, "eadv": eadv_list}), user_id))
    except Exception:
        pass
    return adv_list, eadv_list


HELPER_NAMES = [
    ("Kakashi Ally", "Guy Support"),
    ("Anbu Captain", "Jounin Guard"),
    ("Konoha Elite", "Sand Striker"),
    ("Leaf Vanguard", "Mist Tracker"),
    ("Shadow Mentor", "Kage Escort"),
]


def _parse_reward_tag(raw_reward):
    m = re.search(r"<(\d+)\|(\d+)>", str(raw_reward or ""))
    if m:
        return int(m.group(1)), int(m.group(2))
    return 0, 0


def _roll_hall_team(hall_type, target_lv):
    pool = HELPER_NINJA_POOL if HELPER_NINJA_POOL else [28, 30, 47, 52, 69, 71, 83, 89, 102]
    picks = random.sample(pool, 2) if len(pool) >= 2 else [pool[0], pool[0]]
    names_pair = random.choice(HELPER_NAMES)
    base_lv = max(10, int(target_lv or 20))
    team = []
    for idx_h, rid in enumerate(picks):
        hlv = max(5, base_lv + random.randint(-2, 6) + (8 if hall_type == 2 else 0))
        hpwr = int(1200 + hlv * (95 if hall_type == 2 else 68) + random.randint(50, 350))
        r_meta = ROLE_BY_ID.get(rid) or {}
        hname = r_meta.get("alt") or names_pair[idx_h]
        team.append([int(rid), str(hname)[:20], int(hlv), int(hpwr), None])
    return team


def get_or_init_recruit_hall_state(cur, user_id):
    rec_out = {}
    for h_type in (1, 2):
        r_list = RECRUIT_LIST_BY_TYPE.get(h_type) or []
        row = None
        try:
            cur.execute("SELECT idx, progress, team_json FROM player_recruit_hall WHERE user_id = %s AND hall_type = %s", (user_id, h_type))
            row = cur.fetchone()
        except Exception:
            row = None

        idx = int((row or {}).get("idx") or 0)
        prog = max(0, min(100, int((row or {}).get("progress") or 0)))
        completed = idx >= len(r_list) and len(r_list) > 0
        eff_idx = min(idx, max(0, len(r_list) - 1)) if r_list else 0
        entry = r_list[eff_idx] if r_list else {"id": 47 if h_type == 1 else 99, "level": 15, "energy": 10, "gold": 35, "reward": "<47|1>"}
        target_lv = int(entry.get("level") or 20)

        team = None
        if row and row.get("team_json"):
            try:
                parsed_t = json.loads(row["team_json"])
                if isinstance(parsed_t, list) and len(parsed_t) == 2:
                    team = parsed_t
            except Exception:
                team = None

        if not team:
            team = _roll_hall_team(h_type, target_lv)
            try:
                cur.execute("""
                    INSERT INTO player_recruit_hall (user_id, hall_type, idx, progress, team_json)
                    VALUES (%s, %s, %s, %s, %s)
                    ON DUPLICATE KEY UPDATE team_json = VALUES(team_json)
                """, (user_id, h_type, idx, prog, json.dumps(team)))
            except Exception:
                pass

        rew_id, _ = _parse_reward_tag(entry.get("reward"))
        if h_type == 1:
            rec_out["recInfo"] = {
                "idx": idx,
                "rid": None,
                "progress": 100 if completed else prog,
                "team": team,
                "energy": int(entry.get("energy") or 10),
                "completed": bool(completed)
            }
        else:
            rec_out["newRecInfo"] = {
                "idx": idx,
                "rid": None,
                "progress": 100 if completed else prog,
                "team": team,
                "gold": int(entry.get("gold") or 35),
                "rewardHero": bool(0 < rew_id < 1000),
                "completed": bool(completed)
            }
    return rec_out["recInfo"], rec_out["newRecInfo"]


def get_hot_spring_state(cur, user_id, username, now_sec):
    prac_info = {"ptype": -1, "hid": -1, "shine": ""}
    practice_rules = {"current": None}
    bath_cd = 0
    try:
        cur.execute("SELECT hid, ptype, start_time, duration, exp_reward FROM player_hot_springs WHERE user_id = %s LIMIT 1", (user_id,))
        hs = cur.fetchone()
        # Check if any active premium bath exists in realm for `shine`
        cur.execute("""
            SELECT u.username FROM player_hot_springs phs
            JOIN users u ON u.id = phs.user_id
            WHERE phs.ptype = 1 AND (%s - phs.start_time) < phs.duration
            ORDER BY phs.start_time DESC LIMIT 1
        """, (now_sec,))
        sh_row = cur.fetchone()
        shine_name = str(sh_row["username"]) if sh_row and sh_row.get("username") else ""
        prac_info["shine"] = shine_name

        if hs and int(hs.get("hid") or 0) > 0 and int(hs.get("ptype") if hs.get("ptype") is not None else -1) in (0, 1):
            hid = int(hs["hid"])
            ptype = int(hs["ptype"])
            start_t = int(hs.get("start_time") or now_sec)
            dur = max(1, int(hs.get("duration") or 28800))
            rem = max(0, (start_t + dur) - now_sec)
            bath_cd = rem
            prac_info["ptype"] = ptype
            prac_info["hid"] = hid
            if ptype == 1 and rem > 0 and not prac_info["shine"]:
                prac_info["shine"] = str(username or "Shinobi")
            practice_rules["current"] = {
                "sessionKey": f"{user_id}:{start_t}:{ptype}:{hid}"
            }
    except Exception:
        pass
    return prac_info, practice_rules, bath_cd


def get_player_bag_items(cur, user_id):
    items_out = []
    try:
        cur.execute("SELECT category, slot_idx, item_id, count FROM player_items WHERE user_id = %s AND count > 0 ORDER BY category ASC, slot_idx ASC", (user_id,))
        for r in cur.fetchall():
            items_out.append({
                "c": int(r["category"]),
                "idx": int(r["slot_idx"]),
                "id": int(r["item_id"]),
                "s": int(r["count"])
            })
    except Exception:
        pass
    return items_out


def grant_bag_item(cur, user_id, item_id, add_count, category=3):
    item_id = int(item_id)
    add_count = max(1, int(add_count))
    cur.execute(
        "SELECT slot_idx, count FROM player_items WHERE user_id = %s AND category = %s AND item_id = %s LIMIT 1",
        (user_id, category, item_id)
    )
    existing = cur.fetchone()
    if existing:
        slot_idx = int(existing["slot_idx"])
        new_cnt = min(9999, int(existing["count"] or 0) + add_count)
        cur.execute(
            "UPDATE player_items SET count = %s WHERE user_id = %s AND category = %s AND slot_idx = %s",
            (new_cnt, user_id, category, slot_idx)
        )
    else:
        cur.execute("SELECT slot_idx FROM player_items WHERE user_id = %s AND category = %s ORDER BY slot_idx ASC", (user_id, category))
        used = {int(r["slot_idx"]) for r in cur.fetchall()}
        slot_idx = 0
        while slot_idx in used:
            slot_idx += 1
        new_cnt = min(9999, add_count)
        cur.execute(
            "INSERT INTO player_items (user_id, category, slot_idx, item_id, count) VALUES (%s, %s, %s, %s, %s)",
            (user_id, category, slot_idx, item_id, new_cnt)
        )
    return {"c": int(category), "idx": slot_idx, "id": item_id, "s": new_cnt}

def get_player_full_data(user_identifier):
    conn = get_db()
    try:
        with conn.cursor() as cur:
            user = None
            # If user_identifier is numeric, query by user id first
            if str(user_identifier).isdigit():
                cur.execute("SELECT * FROM users WHERE id = %s LIMIT 1", (int(user_identifier),))
                user = cur.fetchone()
            if not user:
                cur.execute("SELECT * FROM users WHERE username = %s OR email = %s LIMIT 1", (str(user_identifier), str(user_identifier)))
                user = cur.fetchone()
            if not user:
                try:
                    cur.execute("SELECT * FROM users WHERE remember_token = %s LIMIT 1", (str(user_identifier),))
                    user = cur.fetchone()
                except Exception:
                    pass
            if not user:
                # Check .last_login cache
                last_login_file = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'storage', 'last_login.json')
                if not os.path.exists(last_login_file):
                    last_login_file = os.path.join(os.path.dirname(os.path.abspath(__file__)), '.last_login')
                if os.path.exists(last_login_file):
                    try:
                        with open(last_login_file, 'r', encoding='utf-8') as lf:
                            ll_data = json.load(lf)
                            ll_uname = ll_data.get('username')
                            if ll_uname:
                                cur.execute("SELECT * FROM users WHERE username = %s LIMIT 1", (ll_uname,))
                                user = cur.fetchone()
                    except Exception:
                        pass
            if not user:
                # Fallback to latest non-admin active user or user 1
                cur.execute("SELECT * FROM users WHERE id > 1 ORDER BY id DESC LIMIT 1")
                user = cur.fetchone()
            if not user:
                cur.execute("SELECT * FROM users ORDER BY id ASC LIMIT 1")
                user = cur.fetchone()

            if not user:
                # Default fallback user
                user = {
                    "id": 1,
                    "username": str(user_identifier) or "Shinobi",
                    "level": 50,
                    "silver": 9999999,
                    "gold": 999999,
                    "stamina": 200,
                    "avatar_ninja_id": 102
                }

            user_id = user["id"]

            # Query player ninjas
            cur.execute("""
                SELECT pn.*, mn.name as ninja_name, mn.quality, mn.grade, mn.chakra_type, mn.special_jutsu_id, mn.learnable_jutsus,
                       mn.base_hp, mn.base_atk, mn.base_def, mn.base_speed
                FROM player_ninjas pn
                JOIN master_ninjas mn ON pn.ninja_id = mn.id
                WHERE pn.user_id = %s
            """, (user_id,))
            p_ninjas = cur.fetchall()

            # If no ninjas in DB, give default starter ninja Naruto (ID 17, Grade C, Sexy Jutsu ID 1092)
            if not p_ninjas:
                cur.execute("INSERT INTO player_ninjas (user_id, ninja_id, level, exp, is_main, jutsu_slot_1) VALUES (%s, 17, 1, 0, 1, 1092)", (user_id,))
                cur.execute("""
                    SELECT pn.*, mn.name as ninja_name, mn.quality, mn.grade, mn.chakra_type, mn.special_jutsu_id, mn.learnable_jutsus,
                           mn.base_hp, mn.base_atk, mn.base_def, mn.base_speed
                    FROM player_ninjas pn
                    JOIN master_ninjas mn ON pn.ninja_id = mn.id
                    WHERE pn.user_id = %s
                """, (user_id,))
                p_ninjas = cur.fetchall()

            hero_list = []
            heros_map = {}
            mars = []
            public_heroes = {}
            total_team_power = 0

            # Track 3 combat formation slots (Slot 1, 2, 3) and 12 deploy board support slots (Slot 1..12)
            combat_slots = {1: None, 2: None, 3: None}
            deploy_slots = {i: None for i in range(1, 13)}
            used_ninja_ids = set()

            for row in p_ninjas:
                hid = int(row["id"])
                nid = int(row["ninja_id"])
                hero_list.append(hid)

                slot = int(row.get("is_main") or 0)
                if slot in [1, 2, 3] and combat_slots[slot] is None:
                    if nid not in used_ninja_ids:
                        combat_slots[slot] = hid
                        used_ninja_ids.add(nid)
                    else:
                        cur.execute("UPDATE player_ninjas SET is_main = 0 WHERE id = %s", (hid,))

                d_slot = int(row.get("deploy_slot") or 0)
                if 1 <= d_slot <= 12 and deploy_slots[d_slot] is None:
                    if nid not in used_ninja_ids:
                        deploy_slots[d_slot] = hid
                        used_ninja_ids.add(nid)
                    else:
                        cur.execute("UPDATE player_ninjas SET deploy_slot = 0 WHERE id = %s", (hid,))

                # Split learnable jutsus
                eskills = []
                if row.get("learnable_jutsus"):
                    for s in str(row["learnable_jutsus"]).split("|"):
                        if s.strip().isdigit():
                            eskills.append(int(s.strip()))

                # Collect equipped skills into authentic 2D RoleData.skill array:
                # skill[0] = [slot1, slot2, slot3, slot4, slot5] (Ninjutsu School 5 slots)
                # skill[1] = [summon_jutsu_id] (Summon School slot)
                # skill[2] = []
                # skill[3] = [biju_jutsu_id] (Tailed Beast Altar slot)
                s_slots = [int(row.get(f"jutsu_slot_{k}") or 0) for k in range(1, 6)]
                sum_val = int(row.get("summon_jutsu_id") or 0)
                biju_val = int(row.get("biju_jutsu_id") or 0)
                sstar_map = parse_sstar_dict(row.get("jutsu_sstar"))
                dirty_skill_cols = False

                # Auto-migrate any misplaced Summon (type=1) or Biju (type=3) skill out of normal Ninjutsu slots!
                for idx_k in range(5):
                    sid_k = s_slots[idx_k]
                    if sid_k > 0:
                        sk_t = int((SKILL_BY_ID.get(sid_k) or {}).get("type", 0))
                        if sk_t == 1:
                            s_slots[idx_k] = 0
                            old_st = int(sstar_map.pop(f"0-{idx_k}", 0) or 0)
                            if sum_val == 0:
                                sum_val = sid_k
                                if old_st > 0:
                                    sstar_map["1-0"] = old_st
                            dirty_skill_cols = True
                        elif sk_t == 3:
                            s_slots[idx_k] = 0
                            old_st = int(sstar_map.pop(f"0-{idx_k}", 0) or 0)
                            if biju_val == 0:
                                biju_val = sid_k
                                if old_st > 0:
                                    sstar_map["3-0"] = old_st
                            dirty_skill_cols = True

                nin_init, sum_init, biju_init = get_role_starter_skills(nid, row.get("special_jutsu_id") or 0)
                if all(v == 0 for v in s_slots) and nin_init > 0:
                    s_slots[0] = nin_init
                    dirty_skill_cols = True
                if sum_val == 0 and sum_init > 0 and all(v == 0 for v in s_slots[1:]):
                    sum_val = sum_init
                    dirty_skill_cols = True
                if biju_val == 0 and biju_init > 0:
                    biju_val = biju_init
                    dirty_skill_cols = True

                if dirty_skill_cols:
                    cur.execute("""
                        UPDATE player_ninjas
                        SET jutsu_slot_1 = %s, jutsu_slot_2 = %s, jutsu_slot_3 = %s, jutsu_slot_4 = %s, jutsu_slot_5 = %s,
                            summon_jutsu_id = %s, biju_jutsu_id = %s, jutsu_sstar = %s
                        WHERE id = %s
                    """, (s_slots[0], s_slots[1], s_slots[2], s_slots[3], s_slots[4], sum_val, biju_val, json.dumps(sstar_map), hid))

                summon_arr = [sum_val] if sum_val > 0 else []
                biju_arr = [biju_val] if biju_val > 0 else []
                extra_skills = summon_arr + biju_arr

                lv = max(1, int(row.get("level", 1) or 1))
                rxp_val = max(0, int(row.get("exp", 0) or 0))
                slv_val = max(0, int(row.get("slv", 0) or 0))
                pt_val = max(0, int(row.get("star_pt", 0) or 0))
                qlv_val = max(0, int(row.get("qlv", 0) or 0))

                base_hp = int(row.get("base_hp") or 300)
                base_atk = int(row.get("base_atk") or 60)
                base_def = int(row.get("base_def") or 60)
                base_spd = int(row.get("base_speed") or 60)

                # Authentic `PropertyTools.getRoleTypeNum` scaling: (1 + 0.1 * (lv - 1)) * base * (1 + 0.05 * (qlv + slv))
                lv_mult = 1.0 + 0.1 * (lv - 1)
                grade_mult = 1.0 + 0.05 * (qlv_val + slv_val)
                hp = int(round(lv_mult * base_hp * grade_mult))
                att = int(round(lv_mult * base_atk * grade_mult))
                defe = int(round(lv_mult * base_def * grade_mult))
                agi = int(round(lv_mult * base_spd * grade_mult))
                sstar_bonus = sum(max(0, int(v)) * 12 for v in sstar_map.values())
                power = int(att * 2.5 + defe * 2.0 + hp * 0.6 + agi * 1.5) + sstar_bonus

                active_skill_ids = [sid for sid in s_slots if sid > 0] + extra_skills
                if not active_skill_ids:
                    active_skill_ids = [nin_init] if nin_init > 0 else ([sum_init] if sum_init > 0 else [1149])
                q_val = max(1, min(8, int(row.get("quality", 1) or 1)))
                eff_q_val = min(8, q_val + (slv_val // 5))

                hero_obj = {
                    "id": nid,
                    "hid": hid,
                    "name": row.get("name") or row.get("ninja_name") or "Ninja",
                    "lv": lv,
                    "exp": rxp_val,
                    "rxp": rxp_val,
                    "quality": eff_q_val,
                    "chakra": [int(row.get("chakra_type") or 1)],
                    "skill": [s_slots, summon_arr, [], biju_arr],
                    "sstar": sstar_map,
                    "skills": active_skill_ids,
                    "eskill": active_skill_ids,
                    "star": slv_val % 5,
                    "costume": 0,
                    "qlv": qlv_val,
                    "slv": slv_val,
                    "pt": pt_val,
                    "hp": hp,
                    "att": att,
                    "def": defe,
                    "agi": agi,
                    "power": power
                }
                heros_map[str(hid)] = hero_obj
                public_heroes[str(hid)] = {
                    "att": att,
                    "def": defe,
                    "hp": hp,
                    "agi": agi,
                    "power": power
                }

            # Ensure leader slot 1 has a valid authentic ninja
            if not combat_slots[1]:
                for row in p_ninjas:
                    if int(row["id"]) not in combat_slots.values():
                        combat_slots[1] = int(row["id"])
                        cur.execute("UPDATE player_ninjas SET is_main = 1 WHERE id = %s", (combat_slots[1],))
                        break

            # Build strictly 3-element mars list (slot 1, slot 2, slot 3)
            mars = [
                combat_slots[1] if combat_slots[1] else 0,
                combat_slots[2] if combat_slots[2] else 0,
                combat_slots[3] if combat_slots[3] else 0
            ]
            if mars == [0, 0, 0] and hero_list:
                mars[0] = hero_list[0]

            for m_hid in mars:
                if m_hid and str(m_hid) in heros_map:
                    total_team_power += heros_map[str(m_hid)]["power"]

            # Authentic aids list for HouYuanTuan (Deploy Board - 12 Slots)
            aids = []
            max_d_slot = 0
            for s in range(1, 13):
                if deploy_slots[s] is not None:
                    max_d_slot = s

            for s in range(1, max(max_d_slot + 1, 1)):
                if max_d_slot > 0:
                    aids.append(deploy_slots[s] if deploy_slots[s] is not None else 0)

            # Building list with separate silver produce CD (cd[0]), basic func CD (cd[1]), and adv func CD (cd[2])
            now_sec = int(time.time())
            today_str = today_wib_str()
            vip_lv_cur = max(0, min(12, int(user.get("vip_level") or 0)))
            cur.execute("SELECT id, cd FROM master_buildings")
            mb_rows = {r["id"]: r for r in cur.fetchall()}

            cur.execute("SELECT building_id, level, last_produce_time, last_basic_time, last_adv_time, free_draws, last_free_date FROM player_buildings WHERE user_id = %s", (user_id,))
            pb_rows = {r["building_id"]: r for r in cur.fetchall()}

            prac_info, practice_rules, hot_spring_cd = get_hot_spring_state(cur, user_id, user.get("username"), now_sec)
            rec_info_data, new_rec_info_data = get_or_init_recruit_hall_state(cur, user_id)
            bag_items = get_player_bag_items(cur, user_id)

            build_map = {}
            for b_id in range(1, 18):
                mb = mb_rows.get(b_id, {})
                pb = pb_rows.get(b_id, {})
                b_lv = pb.get("level", 10) or 10
                last_time = int(pb.get("last_produce_time") or 0)
                basic_last = int(pb.get("last_basic_time") or 0)
                adv_last = int(pb.get("last_adv_time") or 0)

                # cd[0]: Silver produce cooldown from Building.js first pipe segment
                cd_sec = 0
                raw_cd = mb.get("cd") or ""
                if raw_cd:
                    try:
                        cd_min = int(raw_cd.split("|")[0])
                        cd_sec = cd_min * 60
                    except Exception:
                        cd_sec = 3600
                elif b_id in (1, 2, 3):
                    cd_sec = 3600
                elif b_id in (5, 6):
                    cd_sec = 7200
                elif b_id in (9, 12, 17):
                    cd_sec = 14400
                elif b_id in (7, 10, 14, 15, 16):
                    cd_sec = 28800

                remaining_cd = 0
                if last_time > 0 and cd_sec > 0:
                    elapsed = now_sec - last_time
                    if elapsed < cd_sec:
                        remaining_cd = cd_sec - elapsed

                # Building 1 (Ninja Hut), Building 2 (Ninjutsu School), & Building 3 (Ramen Restaurant) daily quotas & CDs
                free_quota = 0
                func0_cd = 0
                func1_cd = 0
                if b_id == 1:
                    last_f_date = pb.get("last_free_date") or ""
                    if last_f_date != today_str:
                        free_quota = 5
                        cur.execute("""
                            INSERT INTO player_buildings (user_id, building_id, level, last_produce_time, free_draws, last_free_date)
                            VALUES (%s, 1, %s, %s, 5, %s)
                            ON DUPLICATE KEY UPDATE free_draws = 5, last_free_date = %s
                        """, (user_id, b_lv, last_time, today_str, today_str))
                    else:
                        free_quota = int(pb.get("free_draws") if pb.get("free_draws") is not None else 5)
                    # cd[1] = Basic recruit 5m CD (if daily free left, count down from basic_last; if 0 left, keep >0 so primary_Icon stays hidden)
                    if free_quota <= 0:
                        func0_cd = 300
                    elif basic_last > 0 and (now_sec - basic_last) < 300:
                        func0_cd = 300 - (now_sec - basic_last)
                    else:
                        func0_cd = 0
                    # cd[2] = Advanced capture 24h CD
                    if adv_last > 0 and (now_sec - adv_last) < 86400:
                        func1_cd = 86400 - (now_sec - adv_last)
                    else:
                        func1_cd = 0

                elif b_id == 2:
                    last_f_date = pb.get("last_free_date") or ""
                    if last_f_date != today_str:
                        free_quota = 5
                        cur.execute("""
                            INSERT INTO player_buildings (user_id, building_id, level, last_produce_time, free_draws, last_free_date)
                            VALUES (%s, 2, %s, %s, 5, %s)
                            ON DUPLICATE KEY UPDATE free_draws = 5, last_free_date = %s
                        """, (user_id, b_lv, last_time, today_str, today_str))
                    else:
                        free_quota = int(pb.get("free_draws") if pb.get("free_draws") is not None else 5)
                    # cd[1] = Basic scroll train 10m CD
                    if basic_last > 0 and (now_sec - basic_last) < 600:
                        func0_cd = 600 - (now_sec - basic_last)
                    elif free_quota <= 0:
                        func0_cd = 600
                    else:
                        func0_cd = 0

                elif b_id == 3:
                    # Ramen Restaurant daily customer silver robbery quota (`vipList[vipLv].times[1]`)
                    max_ramen_rob = VIP_RAMEN_LIMIT.get(vip_lv_cur, 3)
                    last_f_date = pb.get("last_free_date") or ""
                    if last_f_date != today_str:
                        free_quota = max_ramen_rob
                        cur.execute("""
                            INSERT INTO player_buildings (user_id, building_id, level, last_produce_time, free_draws, last_free_date)
                            VALUES (%s, 3, %s, %s, %s, %s)
                            ON DUPLICATE KEY UPDATE free_draws = %s, last_free_date = %s
                        """, (user_id, b_lv, last_time, max_ramen_rob, today_str, max_ramen_rob, today_str))
                    else:
                        free_quota = int(pb.get("free_draws") if pb.get("free_draws") is not None else max_ramen_rob)
                    func0_cd = 0

                elif b_id == 5:
                    # Summon School (Building 5) daily 1/1 free basic train + 24h CD
                    last_f_date = pb.get("last_free_date") or ""
                    if last_f_date != today_str:
                        free_quota = 1
                        cur.execute("""
                            INSERT INTO player_buildings (user_id, building_id, level, last_produce_time, free_draws, last_free_date)
                            VALUES (%s, 5, %s, %s, 1, %s)
                            ON DUPLICATE KEY UPDATE free_draws = 1, last_free_date = %s
                        """, (user_id, b_lv, last_time, today_str, today_str))
                    else:
                        free_quota = int(pb.get("free_draws") if pb.get("free_draws") is not None else 1)
                    if basic_last > 0 and (now_sec - basic_last) < 86400:
                        func0_cd = 86400 - (now_sec - basic_last)
                    elif free_quota <= 0:
                        func0_cd = 86400
                    else:
                        func0_cd = 0

                elif b_id == 6:
                    # Hot Spring (Building 6) active bath countdown lives in cd[1] (`BuildData.getCD(6, 0)` -> `getCD_Idx(6, 1)`)
                    func0_cd = hot_spring_cd

                elif b_id in (12, 15):
                    # Shadow Ninja Hall (12) & Kage Ninja Hall (15): 10 daily free team refreshes (`Building.js` initValue="10")
                    last_f_date = pb.get("last_free_date") or ""
                    if last_f_date != today_str:
                        free_quota = 10
                        cur.execute("""
                            INSERT INTO player_buildings (user_id, building_id, level, last_produce_time, free_draws, last_free_date)
                            VALUES (%s, %s, %s, %s, 10, %s)
                            ON DUPLICATE KEY UPDATE free_draws = 10, last_free_date = %s
                        """, (user_id, b_id, b_lv, last_time, today_str, today_str))
                    else:
                        free_quota = int(pb.get("free_draws") if pb.get("free_draws") is not None else 10)
                    func0_cd = 0

                b_cds = [remaining_cd, func0_cd, func1_cd, 0]

                build_map[str(b_id)] = {
                    "id": b_id,
                    "lv": b_lv,
                    "state": 0,
                    "num": free_quota if b_id in (1, 2, 3, 5, 12, 15) else 0,
                    "cd": b_cds
                }

            # Passive Stamina Regeneration (+1 every 300s up to ENERGY_CAP = 200)
            energy_cap = 200
            energy_interval = 300
            cur_energy = int(user.get("stamina", 100) if user.get("stamina") is not None else 100)
            last_stam_t = int(user.get("last_stamina_time") or 0)
            if cur_energy < energy_cap:
                if last_stam_t <= 0:
                    last_stam_t = now_sec
                    cur.execute("UPDATE users SET last_stamina_time = %s WHERE id = %s", (last_stam_t, user_id))
                else:
                    stam_elapsed = max(0, now_sec - last_stam_t)
                    gained = stam_elapsed // energy_interval
                    if gained > 0:
                        cur_energy = min(energy_cap, cur_energy + gained)
                        last_stam_t = now_sec if cur_energy >= energy_cap else (last_stam_t + gained * energy_interval)
                        cur.execute("UPDATE users SET stamina = %s, last_stamina_time = %s WHERE id = %s", (cur_energy, last_stam_t, user_id))
            else:
                if last_stam_t != 0:
                    last_stam_t = 0
                    cur.execute("UPDATE users SET last_stamina_time = 0 WHERE id = %s", (user_id,))

            regen_sec_left = None
            if cur_energy < energy_cap:
                regen_sec_left = max(1, energy_interval - max(0, now_sec - last_stam_t))

            adv_list, eadv_list = load_or_init_adv_progress(cur, user)
            opened_ch = max(1, len(adv_list))
            cur_ch_cleared = adv_list[opened_ch - 1] if opened_ch - 1 < len(adv_list) else []
            cur_main_stages = CHAPTER_MAIN_STAGES.get(opened_ch, list(range(1, 7)))
            next_frontier_stage = 1
            for ms in cur_main_stages:
                if ms not in cur_ch_cleared:
                    next_frontier_stage = ms
                    break
            else:
                next_frontier_stage = max(cur_main_stages)

            cur_ramen_slot = get_ramen_stamina_slot()
            claimed_ramen_slot = str(user.get("ramen_claim_slot") or "")
            ramen_ges_flag = 1 if (cur_ramen_slot and claimed_ramen_slot != cur_ramen_slot) else 0

            data = {
                "player": {
                    "name": user["username"],
                    "userId": str(user_id),
                    "id": user_id,
                    "lv": max(int(user.get("level", 1) or 1), 1),
                    "exp": int(user.get("exp", 0) or 0),
                    "gold": int(user.get("gold", 0) or 0),
                    "silver": int(user.get("silver", 0) or 0),
                    "energy": cur_energy,
                    "ges": ramen_ges_flag,
                    "coin": int(user.get("coin", 0) or 0),
                    "vipLv": int(user.get("vip_level") or 0),
                    "vipExp": int(user.get("vip_exp") or 0),
                    "arenapoint": int(user.get("arena_points", 0) or 0),
                    "sbet": 0,
                    "bet": 0,
                    "giftStatus": {},
                    "giftValue": {},
                    "giftDay": 0,
                    "spoint": int(user.get("spoint") or 0),
                    "drawsCount": int(user.get("gacha_pity") or 0),
                    "drawsNewCount": int(user.get("crane_pity") or 0),
                    "operStatus": 0,
                    "fund": 1,
                    "mCard": 0,
                    "unlockSkillLv": 3,
                    "isOpenMonthCard": 1,
                    "isOpenGiftCode": 1,
                    "beastOpen": 1
                },
                "heros": {
                    "heroList": hero_list,
                    "heros": heros_map,
                    "hes": heros_map,
                    "mars": mars,
                    "marsLeng": 3,
                    "rings": [],
                    "ringsLeng": 9,
                    "aids": aids,
                    "aidsTiro": len(aids) == 0,
                    "publicStats": {
                        "version": 1,
                        "teamPower": total_team_power,
                        "heroes": public_heroes
                    }
                },
                "hes": heros_map,
                "adventure": {
                    "adv": adv_list,
                    "eadv": eadv_list,
                    "maxAdv": opened_ch,
                    "chapter": opened_ch,
                    "currentChpater": opened_ch,
                    "currentStage": next_frontier_stage,
                    "lastCurrentChpater": opened_ch,
                    "lastStage": next_frontier_stage,
                    "currentAdventType": 1,
                    "showMenu": 0
                },
                "buildings": {
                    "build": build_map
                },
                "inventory": {
                    "items": bag_items,
                    "itemList": bag_items
                },
                "itemList": bag_items,
                "quest": {
                    "quests": []
                },
                "pracInfo": prac_info,
                "practiceRules": practice_rules,
                "guys": {
                    "list": []
                },
                "recInfo": rec_info_data,
                "newRecInfo": new_rec_info_data,
                "enterGame": {
                    "code": 1,
                    "success": True
                },
                "onboarding": {
                    "version": 1,
                    "coreCompleted": True
                },
                "energyRegen": {
                    "sec": regen_sec_left,
                    "interval": energy_interval,
                    "amount": 1,
                    "cap": energy_cap
                },
                "skillLesson": {
                    "pending": None
                },
                "laboratoryRules": LABORATORY_RULES,
                "activities": {
                    "list": [{"id": 60, "types": "33", "values": "190"}]
                },
                "activityRules": {
                    "definitions": [{"id": 60, "name": "Special Claw Crane", "types": "33", "values": "190"}],
                    "giftTextOverrides": []
                }
            }
            return data
    finally:
        conn.close()

import random

def roll_grade(hut_type):
    if hut_type == 'basic':
        # D: 55%, C: 35%, B: 8.5%, A: 1.4%, S: 0.1%
        r = random.uniform(0.1, 100.0)
        if r <= 0.1: return 'S'
        if r <= 1.5: return 'A'
        if r <= 10.0: return 'B'
        if r <= 45.0: return 'C'
        return 'D'
    elif hut_type == 'advanced':
        # UR: 0.2%, SSS: 0.8%, SS: 3.0%, S: 9.0%, A: 32.0%, B: 55.0%
        r = random.uniform(0.1, 100.0)
        if r <= 0.2: return 'UR'
        if r <= 1.0: return 'SSS'
        if r <= 4.0: return 'SS'
        if r <= 13.0: return 'S'
        if r <= 45.0: return 'A'
        return 'B'
    elif hut_type == 'special_guaranteed':
        # Slot 10 of 10-combo capture: guaranteed Grade A or higher
        # UR: 1.5%, SSS: 4.5%, SS: 14.0%, S: 30.0%, A: 50.0%
        r = random.uniform(0.1, 100.0)
        if r <= 1.5: return 'UR'
        if r <= 6.0: return 'SSS'
        if r <= 20.0: return 'SS'
        if r <= 50.0: return 'S'
        return 'A'
    elif hut_type in ('crane', 'crane_10x'):
        # Authentic Catchninja.js: S (88.4%), SS (9.0%), SSS (2.0%), UR (0.6%)
        r = random.randint(1, 10000)
        if r <= 8840: return 'S'
        if r <= 9740: return 'SS'
        if r <= 9940: return 'SSS'
        return 'UR'
    return 'D'

def execute_gacha(user_identifier, hut_type):
    conn = get_db()
    try:
        with conn.cursor() as cur:
            # 1. Fetch user
            user = None
            if str(user_identifier).isdigit():
                cur.execute("SELECT * FROM users WHERE id = %s LIMIT 1", (int(user_identifier),))
                user = cur.fetchone()
            if not user:
                cur.execute("SELECT * FROM users WHERE username = %s OR email = %s LIMIT 1", (str(user_identifier), str(user_identifier)))
                user = cur.fetchone()
            if not user:
                cur.execute("SELECT * FROM users ORDER BY id ASC LIMIT 1")
                user = cur.fetchone()
            if not user:
                raise Exception("User not found.")

            user_id = user["id"]
            user_silver = int(user.get("silver", 0))
            user_gold = int(user.get("gold", 0))
            current_pity = int(user.get("gacha_pity", 0) or 0)
            current_crane_pity = int(user.get("crane_pity", 0) or 0)

            now_sec = int(time.time())
            today_str = today_wib_str()

            # Check Ninja Hut (Building 1) daily free quota & advance cooldown
            cur.execute("SELECT * FROM player_buildings WHERE user_id = %s AND building_id = 1", (user_id,))
            pb_hut = cur.fetchone()
            hut_free_draws = 5
            hut_last_date = ""
            hut_last_adv = 0
            if pb_hut:
                hut_last_date = pb_hut.get("last_free_date") or ""
                hut_last_adv = int(pb_hut.get("last_adv_time") or 0)
                if hut_last_date == today_str:
                    hut_free_draws = int(pb_hut.get("free_draws") if pb_hut.get("free_draws") is not None else 5)
                else:
                    hut_free_draws = 5
            else:
                cur.execute("""
                    INSERT INTO player_buildings (user_id, building_id, level, last_produce_time, last_basic_time, last_adv_time, free_draws, last_free_date)
                    VALUES (%s, 1, 10, 0, 0, 0, 5, %s)
                """, (user_id, today_str))

            cost_silver = 0
            cost_gold = 0
            pull_count = 1
            is_crane = False
            force_ur = False

            if hut_type == 'basic':
                pull_count = 1
                if hut_free_draws > 0:
                    hut_free_draws -= 1
                    cost_silver = 0
                    cur.execute("""
                        INSERT INTO player_buildings (user_id, building_id, level, last_basic_time, free_draws, last_free_date)
                        VALUES (%s, 1, 10, %s, %s, %s)
                        ON DUPLICATE KEY UPDATE last_basic_time = %s, free_draws = %s, last_free_date = %s
                    """, (user_id, now_sec, hut_free_draws, today_str, now_sec, hut_free_draws, today_str))
                else:
                    cost_silver = min(user_silver, 30000)

            elif hut_type == 'advanced':
                pull_count = 1
                adv_is_free = (hut_last_adv == 0 or (now_sec - hut_last_adv) >= 86400)
                if adv_is_free:
                    cost_gold = 0
                    cur.execute("""
                        INSERT INTO player_buildings (user_id, building_id, level, last_adv_time, last_free_date)
                        VALUES (%s, 1, 10, %s, %s)
                        ON DUPLICATE KEY UPDATE last_adv_time = %s
                    """, (user_id, now_sec, today_str, now_sec))
                else:
                    cost_gold = min(user_gold, 298)

            elif hut_type == 'special':
                cost_gold = min(user_gold, 2980)
                pull_count = 10
            elif hut_type == 'crane':
                cost_gold = min(user_gold, 298)
                pull_count = 1
                is_crane = True
            elif hut_type == 'crane_10x':
                cost_gold = min(user_gold, 2980)
                pull_count = 10
                is_crane = True
            elif hut_type in ('raffle50', 'raffle_new50'):
                pull_count = 1
                force_ur = True
                if hut_type == 'raffle_new50':
                    is_crane = True
                    if current_crane_pity < 50:
                        raise Exception("Kumpulkan 50x Claw Crane terlebih dahulu untuk klaim Guarantee Ninja UR.")
                else:
                    if current_pity < 50:
                        raise Exception("Kumpulkan 50x Advance Capture terlebih dahulu untuk klaim Guarantee Ninja UR.")
            else:
                raise Exception(f"Unknown hut type: {hut_type}")

            # Check if player has any ninja yet
            cur.execute("SELECT COUNT(*) as count FROM player_ninjas WHERE user_id = %s", (user_id,))
            has_ninja = cur.fetchone()["count"] > 0

            recruited_ninjas = []
            for i in range(pull_count):
                is_slot_10 = (hut_type == 'special' and i == 9)
                target_grade = 'D'

                if force_ur:
                    target_grade = 'UR'
                    if is_crane:
                        current_crane_pity = max(0, current_crane_pity - 50)
                    else:
                        current_pity = max(0, current_pity - 50)
                elif is_crane:
                    current_crane_pity += 1
                    target_grade = roll_grade('crane')
                else:
                    if hut_type == 'basic':
                        target_grade = roll_grade('basic')
                    elif is_slot_10:
                        current_pity += 1
                        target_grade = roll_grade('special_guaranteed')
                    else:
                        current_pity += 1
                        target_grade = roll_grade('advanced')

                cur.execute("SELECT * FROM master_ninjas WHERE grade = %s AND gacha_available = 1 AND id BETWEEN 1 AND 221 ORDER BY RAND() LIMIT 1", (target_grade,))
                ninja = cur.fetchone()
                if not ninja:
                    cur.execute("SELECT * FROM master_ninjas WHERE gacha_available = 1 AND id BETWEEN 1 AND 221 ORDER BY RAND() LIMIT 1")
                    ninja = cur.fetchone()

                is_main = 1 if (not has_ninja and i == 0) else 0
                nin_init, sum_init, biju_init = get_role_starter_skills(ninja["id"], ninja.get("special_jutsu_id", 1149))
                cur.execute(
                    "INSERT INTO player_ninjas (user_id, ninja_id, level, exp, is_main, jutsu_slot_1, summon_jutsu_id, biju_jutsu_id) VALUES (%s, %s, 1, 0, %s, %s, %s, %s)",
                    (user_id, ninja["id"], is_main, nin_init, sum_init, biju_init)
                )
                p_id = cur.lastrowid
                recruited_ninjas.append({
                    "player_ninja_id": p_id,
                    "ninja_id": ninja["id"],
                    "ninja": ninja
                })

            # Automatic 50/50 Guarantee Bonus UR Ninja WITHOUT consuming/replacing the captured ninja!
            # e.g. at 49/50 -> clicking Advance Capture rolls 1 normal C..UR ninja AND auto-grants +1 UR ninja = 2 ninjas at once!
            if not force_ur:
                if is_crane:
                    while current_crane_pity >= 50:
                        current_crane_pity -= 50
                        cur.execute("SELECT * FROM master_ninjas WHERE grade = 'UR' AND gacha_available = 1 AND id BETWEEN 1 AND 221 ORDER BY RAND() LIMIT 1")
                        ur_ninja = cur.fetchone()
                        if ur_ninja:
                            ur_nin, ur_sum, ur_biju = get_role_starter_skills(ur_ninja["id"], ur_ninja.get("special_jutsu_id", 1149))
                            cur.execute(
                                "INSERT INTO player_ninjas (user_id, ninja_id, level, exp, is_main, jutsu_slot_1, summon_jutsu_id, biju_jutsu_id) VALUES (%s, %s, 1, 0, 0, %s, %s, %s)",
                                (user_id, ur_ninja["id"], ur_nin, ur_sum, ur_biju)
                            )
                            ur_pid = cur.lastrowid
                            recruited_ninjas.append({
                                "player_ninja_id": ur_pid,
                                "ninja_id": ur_ninja["id"],
                                "ninja": ur_ninja,
                                "bonus_guarantee": True
                            })
                            print(f"[+] Claw Crane 50/50 Guarantee Reached! Bonus UR Ninja granted: {ur_ninja['name']} (id={ur_ninja['id']})", flush=True)
                elif hut_type in ('advanced', 'special'):
                    while current_pity >= 50:
                        current_pity -= 50
                        cur.execute("SELECT * FROM master_ninjas WHERE grade = 'UR' AND gacha_available = 1 AND id BETWEEN 1 AND 221 ORDER BY RAND() LIMIT 1")
                        ur_ninja = cur.fetchone()
                        if ur_ninja:
                            ur_nin, ur_sum, ur_biju = get_role_starter_skills(ur_ninja["id"], ur_ninja.get("special_jutsu_id", 1149))
                            cur.execute(
                                "INSERT INTO player_ninjas (user_id, ninja_id, level, exp, is_main, jutsu_slot_1, summon_jutsu_id, biju_jutsu_id) VALUES (%s, %s, 1, 0, 0, %s, %s, %s)",
                                (user_id, ur_ninja["id"], ur_nin, ur_sum, ur_biju)
                            )
                            ur_pid = cur.lastrowid
                            recruited_ninjas.append({
                                "player_ninja_id": ur_pid,
                                "ninja_id": ur_ninja["id"],
                                "ninja": ur_ninja,
                                "bonus_guarantee": True
                            })
                            print(f"[+] Ninja Hut 50/50 Guarantee Reached! Bonus UR Ninja granted: {ur_ninja['name']} (id={ur_ninja['id']})", flush=True)

            # Deduct currency & update pity
            if is_crane:
                cur.execute("UPDATE users SET silver = silver - %s, gold = gold - %s, crane_pity = %s WHERE id = %s", (cost_silver, cost_gold, current_crane_pity, user_id))
            else:
                cur.execute("UPDATE users SET silver = silver - %s, gold = gold - %s, gacha_pity = %s WHERE id = %s", (cost_silver, cost_gold, current_pity, user_id))

            first_nid = recruited_ninjas[0]["ninja_id"]
            return {
                "success": True,
                "recruited_ninjas": recruited_ninjas,
                "first_ninja_id": first_nid,
                "count": len(recruited_ninjas),
                "updated_player_data": get_player_full_data(user_id)
            }
    finally:
        conn.close()

async def handler(websocket):
    client_ip = websocket.remote_address
    print(f"[+] New connection from {client_ip} path={websocket.request.path if hasattr(websocket, 'request') else 'nadsocket'}", flush=True)

    current_user = "admin"

    try:
        async for message in websocket:
            print(f"<- RECV: {message[:180]}...", flush=True)
            try:
                pkt = json.loads(message)
            except Exception as e:
                print(f"[!] JSON parse error: {e}", flush=True)
                continue

            pkt_type = pkt.get("type")

            # 1. Login packet (type: 8 = nad.LOG_IN)
            if pkt_type == 8:
                source = pkt.get("source", [])
                print(f"[*] Player raw login packet: {pkt}", flush=True)

                found_user = None
                conn_u = get_db()
                try:
                    with conn_u.cursor() as c_u:
                        candidates = []
                        if isinstance(source, list):
                            for s_item in source:
                                if s_item is not None and str(s_item).strip():
                                    candidates.append(str(s_item).strip())
                        elif isinstance(source, dict):
                            for k in ["user", "account", "username", "uid", "userId", "token", "sgin"]:
                                if k in source and source[k]:
                                    candidates.append(str(source[k]).strip())

                        # Critical: Filter out static device / channel / server strings so they NEVER get confused for users
                        ignored_strings = {"0", "1", "108", "LDGameRoom", "1.1.1", "1.1.3", "2.6.1", "99105", "99104", "99066", "false", "true", "UNKNOWN_WIFI_1.0_UNKNOWN", "None", "null", "[object Object]", "object"}

                        # 1. Explicit account in source[0] (injected by client patch)
                        if isinstance(source, list) and len(source) > 0 and source[0]:
                            first_val = str(source[0]).strip()
                            if first_val and first_val not in ignored_strings:
                                c_u.execute("SELECT * FROM users WHERE username = %s OR email = %s LIMIT 1", (first_val, first_val))
                                found_user = c_u.fetchone()

                        # 2. Look for exact username or email across non-ignored candidates
                        if not found_user:
                            for cand in candidates:
                                if cand in ignored_strings:
                                    continue
                                c_u.execute("SELECT * FROM users WHERE username = %s OR email = %s LIMIT 1", (cand, cand))
                                row = c_u.fetchone()
                                if row:
                                    found_user = row
                                    break

                        # 3. Look for remember_token match safely
                        if not found_user:
                            for cand in candidates:
                                if cand in ignored_strings:
                                    continue
                                try:
                                    c_u.execute("SELECT * FROM users WHERE remember_token = %s LIMIT 1", (cand,))
                                    row = c_u.fetchone()
                                    if row:
                                        found_user = row
                                        break
                                except Exception:
                                    pass

                        # 4. Check active login session file (.last_login / storage/last_login.json)
                        if not found_user:
                            last_login_file = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'storage', 'last_login.json')
                            if not os.path.exists(last_login_file):
                                last_login_file = os.path.join(os.path.dirname(os.path.abspath(__file__)), '.last_login')
                            if os.path.exists(last_login_file):
                                try:
                                    with open(last_login_file, 'r', encoding='utf-8') as lf:
                                        ll_data = json.load(lf)
                                        ll_time = ll_data.get('time', 0)
                                        # Valid if authenticated within last 1 hour
                                        if time.time() - ll_time < 3600:
                                            ll_uname = ll_data.get('username')
                                            ll_uid = ll_data.get('user_id')
                                            if ll_uname:
                                                c_u.execute("SELECT * FROM users WHERE username = %s LIMIT 1", (ll_uname,))
                                                found_user = c_u.fetchone()
                                            elif ll_uid:
                                                c_u.execute("SELECT * FROM users WHERE id = %s LIMIT 1", (int(ll_uid),))
                                                found_user = c_u.fetchone()
                                except Exception as eLL:
                                    print(f"[i] Could not read last_login cache: {eLL}", flush=True)

                        # 5. Look for numeric user ID match (strictly > 1 so serverId 1 is NEVER matched as user 1)
                        if not found_user:
                            for cand in candidates:
                                if cand.isdigit() and int(cand) > 1 and cand not in ignored_strings:
                                    c_u.execute("SELECT * FROM users WHERE id = %s LIMIT 1", (int(cand),))
                                    row = c_u.fetchone()
                                    if row:
                                        found_user = row
                                        break

                        # 6. Fallback: match most recently active / created non-admin user (e.g. akunbaru)
                        if not found_user:
                            c_u.execute("SELECT * FROM users WHERE id > 1 ORDER BY id DESC LIMIT 1")
                            found_user = c_u.fetchone()

                        # 7. Absolute last resort fallback to user 1
                        if not found_user:
                            c_u.execute("SELECT * FROM users ORDER BY id ASC LIMIT 1")
                            found_user = c_u.fetchone()

                        if found_user:
                            current_user = str(found_user["username"])
                        elif candidates:
                            current_user = str(candidates[0])
                except Exception as eFind:
                    print(f"[!] Error resolving login user: {eFind}", flush=True)
                finally:
                    conn_u.close()

                print(f"[*] Resolved active player session: '{current_user}' (user ID: {found_user['id'] if found_user else 'unknown'})", flush=True)

                # 1. Send LOG_IN_SUCCESS (type: 11 = nad.LOG_IN_SUCCESS) -> dismisses loading spinner & triggers client loginSuccess!
                succ_evt = {
                    "type": 11,
                    "source": 0,
                    "timeStamp": now_ms()
                }
                await websocket.send(json.dumps(succ_evt))
                print(f"-> SENT: nad.LOG_IN_SUCCESS (type 11)", flush=True)

                # 2. Send START event (type: 26 = nad.START)
                start_evt = {
                    "type": 26,
                    "source": 0,
                    "timeStamp": now_ms()
                }
                await websocket.send(json.dumps(start_evt))
                print(f"-> SENT: nad.START (type 26)", flush=True)

                # 3. Pre-send full player payload (type 29) to load the village scene immediately
                try:
                    player_data = get_player_full_data(current_user)
                    data_evt = {
                        "type": 29,
                        "cName": "com.jelly.player.DefaultPlayerEvent",
                        "source": player_data,
                        "timeStamp": now_ms()
                    }
                    await websocket.send(json.dumps(data_evt))
                    print(f"-> SENT: Player Data & EnterGame (type 29) for '{current_user}'", flush=True)
                except Exception as ex_pdata:
                    print(f"[!] Error fetching player data on login: {ex_pdata}", flush=True)

            # 2. Network message / CNameEvent (type: 29) or Session message (type: 28)
            elif pkt_type in (28, 29):
                c_name = pkt.get("cName", "")
                source = pkt.get("source", {})

                # Check if this is DefaultPlayerEvent or initial handshake
                if "DefaultPlayerEvent" in str(c_name) or (isinstance(source, dict) and "teamWarst" in source):
                    print(f"[*] Dispatching Player State for '{current_user}'", flush=True)

                    # 1. Send LOG_IN_SUCCESS (type: 11 = nad.LOG_IN_SUCCESS) -> dismisses loading spinner
                    succ_evt = {
                        "type": 11,
                        "source": 0,
                        "timeStamp": now_ms()
                    }
                    await websocket.send(json.dumps(succ_evt))
                    print(f"-> SENT: nad.LOG_IN_SUCCESS (type 11)", flush=True)

                    # 2. Fetch and send full player payload
                    player_data = get_player_full_data(current_user)
                    data_evt = {
                        "type": 29,
                        "cName": "com.jelly.player.DefaultPlayerEvent",
                        "source": player_data,
                        "timeStamp": now_ms()
                    }
                    await websocket.send(json.dumps(data_evt))
                    print(f"-> SENT: Player Data & EnterGame (type 29)", flush=True)

                # Check if this is a Gacha (raffle) recruitment action from client
                elif isinstance(source, dict) and any(k in source for k in ("raffle", "raffle_new", "raffle50", "raffle_new50")):
                    print(f"[*] Handling in-game Gacha action: {source}", flush=True)
                    hut_type = 'basic'
                    if "raffle" in source:
                        r_data = source["raffle"]
                        idx = r_data.get("idx", 0) if isinstance(r_data, dict) else 0
                        if idx == 0:
                            hut_type = 'basic'
                        elif idx == 1:
                            hut_type = 'advanced'
                        else:
                            hut_type = 'special' # 10-combo capture
                    elif "raffle_new" in source:
                        cr_data = source["raffle_new"]
                        idx = cr_data.get("idx", 0) if isinstance(cr_data, dict) else 0
                        hut_type = 'crane' if idx == 0 else 'crane_10x'
                    elif "raffle50" in source:
                        hut_type = 'raffle50'
                    elif "raffle_new50" in source:
                        hut_type = 'raffle_new50'

                    try:
                        g_res = execute_gacha(current_user, hut_type)
                        print(f"[+] In-game Gacha Success: {g_res['count']} ninja(s) recruited (First ID: {g_res['first_ninja_id']})", flush=True)

                        # IMPORTANT PROTOCOL DISTINCTION:
                        # - 1x pulls ('basic', 'advanced', 'crane') open NinJaRoomSelect / NinJaCraneSelect, which REQUIRE operResult.param to be a SINGLE INTEGER!
                        #   (Sending an array for 1x pulls triggers BOTH NinJaRoomScene AND NinJaRoomSelect = double popup, and a 2-element array crashes roleObject[[a,b]]!)
                        #   When 49/50 -> 50/50 grants a 2nd Bonus UR Ninja on a 1x pull, send the 1st ninja as integer in `param` and bonus UR rid(s) in `nhBonusRids`!
                        # - 10x pulls & direct Guarantee claims ('special', 'crane_10x', 'raffle50', 'raffle_new50') stay on NinJaRoomScene / NinJaCraneScene,
                        #   which REQUIRE operResult.param to be a reversed ARRAY of integers popped by openGainNinJa()!
                        is_single_select_scene = hut_type in ('basic', 'advanced', 'crane')
                        if is_single_select_scene:
                            oper_param_val = int(g_res["first_ninja_id"])
                            bonus_rids = [int(r["ninja_id"]) for r in g_res["recruited_ninjas"][1:]]
                        else:
                            oper_param_val = [int(r["ninja_id"]) for r in reversed(g_res["recruited_ninjas"])]
                            bonus_rids = []

                        up_data = g_res["updated_player_data"]

                        # Dismiss loading spinner
                        await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))

                        src_gacha = {
                            "player": up_data["player"],
                            "heros": up_data["heros"],
                            "buildings": {
                                "build": up_data["buildings"]["build"]
                            },
                            "energyRegen": up_data["energyRegen"],
                            "operResult": {
                                "success": True,
                                "type": 41 if hut_type in ("crane", "crane_10x", "raffle_new50") else 1,
                                "res": 0,
                                "param": oper_param_val
                            }
                        }
                        if bonus_rids:
                            src_gacha["nhBonusRids"] = bonus_rids

                        oper_reply = {
                            "type": 29,
                            "source": src_gacha,
                            "timeStamp": now_ms()
                        }
                        await websocket.send(json.dumps(oper_reply))

                    except Exception as ge:
                        print(f"[!] Gacha failed: {ge}", flush=True)
                        err_reply = {
                            "type": 29,
                            "source": {
                                "operResult": {
                                    "success": False,
                                    "type": 1,
                                    "msg": str(ge)
                                }
                            },
                            "timeStamp": now_ms()
                        }
                        await websocket.send(json.dumps(err_reply))

                elif isinstance(source, dict) and ("mars" in source or "setFighter" in source):
                    # Client formation update (3-ninja combat line-up)
                    print(f"[*] Received formation/fighter update from client: {source}", flush=True)
                    if "setFighter" in source:
                        new_mars = source.get("setFighter", {}).get("hids", [])
                    else:
                        new_mars = source.get("mars", [])

                    if isinstance(new_mars, list):
                        conn_m = get_db()
                        try:
                            with conn_m.cursor() as c_m:
                                cur_uid = 1
                                if str(current_user).isdigit():
                                    c_m.execute("SELECT id FROM users WHERE id = %s", (int(current_user),))
                                else:
                                    c_m.execute("SELECT id FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                                u_row = c_m.fetchone()
                                if u_row:
                                    cur_uid = u_row["id"]
                                
                                c_m.execute("UPDATE player_ninjas SET is_main = 0 WHERE user_id = %s", (cur_uid,))
                                seen_mars_nids = set()
                                final_mars = []
                                for idx, hid in enumerate(new_mars[:3]):
                                    if hid and int(hid) > 0:
                                        c_m.execute("SELECT ninja_id FROM player_ninjas WHERE id = %s AND user_id = %s", (int(hid), cur_uid))
                                        n_row = c_m.fetchone()
                                        if n_row and n_row["ninja_id"] not in seen_mars_nids:
                                            seen_mars_nids.add(n_row["ninja_id"])
                                            final_mars.append(int(hid))
                                            c_m.execute("UPDATE player_ninjas SET is_main = %s, deploy_slot = 0 WHERE id = %s AND user_id = %s", (idx + 1, int(hid), cur_uid))
                                        else:
                                            final_mars.append(0)
                                    else:
                                        final_mars.append(0)
                                conn_m.commit()
                        finally:
                            conn_m.close()

                    while len(final_mars) < 3:
                        final_mars.append(0)

                    up_data = get_player_full_data(cur_uid)
                    reply = {
                        "type": 29,
                        "source": {
                            "operResult": {"success": True, "type": 1},
                            "heros": up_data["heros"]
                        },
                        "timeStamp": now_ms()
                    }
                    await websocket.send(json.dumps(reply))

                elif isinstance(source, dict) and ("aids" in source or "aidsPage" in source):
                    # Client deploy board update (HouYuanTuan 8-slot support)
                    print(f"[*] Received aids deploy update from client: {source}", flush=True)
                    new_aids = source.get("aids")
                    if not new_aids and "aidsPage" in source and isinstance(source["aidsPage"], dict):
                        new_aids = source["aidsPage"].get("aids")
                    if isinstance(new_aids, list):
                        conn_a = get_db()
                        try:
                            with conn_a.cursor() as c_a:
                                cur_uid = 1
                                if str(current_user).isdigit():
                                    c_a.execute("SELECT id FROM users WHERE id = %s", (int(current_user),))
                                else:
                                    c_a.execute("SELECT id FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                                u_row = c_a.fetchone()
                                if u_row:
                                    cur_uid = u_row["id"]

                                c_a.execute("UPDATE player_ninjas SET deploy_slot = 0 WHERE user_id = %s", (cur_uid,))
                                # Also get currently deployed ninja_ids in combat lineup (is_main > 0)
                                c_a.execute("SELECT ninja_id FROM player_ninjas WHERE user_id = %s AND is_main > 0", (cur_uid,))
                                seen_aid_nids = {r["ninja_id"] for r in c_a.fetchall()}
                                for idx, hid in enumerate(new_aids[:12]):
                                    if hid and int(hid) > 0:
                                        c_a.execute("SELECT ninja_id FROM player_ninjas WHERE id = %s AND user_id = %s", (int(hid), cur_uid))
                                        n_row = c_a.fetchone()
                                        if n_row and n_row["ninja_id"] not in seen_aid_nids:
                                            seen_aid_nids.add(n_row["ninja_id"])
                                            c_a.execute("UPDATE player_ninjas SET deploy_slot = %s, is_main = 0 WHERE id = %s AND user_id = %s", (idx + 1, int(hid), cur_uid))
                                conn_a.commit()
                        finally:
                            conn_a.close()

                    reply = {"type": 29, "source": {"operResult": {"success": True, "type": 1}}, "timeStamp": now_ms()}
                    await websocket.send(json.dumps(reply))

                elif isinstance(source, dict) and "studySkill" in source:
                    # Client Skill Training:
                    # - type == 0 -> Building 2 (Ninjutsu School / NinJaSchoolScene)
                    # - type == 1 -> Building 5 (Summon School / TongLingXueYuanScene)
                    s_info = source["studySkill"]
                    s_cat = 0
                    st_type = 0
                    hid = 0
                    idx = -1
                    if isinstance(s_info, dict):
                        s_cat = int(s_info.get("type", 0) or 0)
                        st_type = int(s_info.get("studyType", 0) or 0)
                        hid = int(s_info.get("hid", s_info.get("key", s_info.get("id", 0))) or 0)
                        raw_idx = s_info.get("idx", -1)
                        idx = int(raw_idx) if raw_idx is not None else -1
                    print(f"[*] Received studySkill: category={s_cat}, studyType={st_type}, hid={hid}, idx={idx} from {current_user}", flush=True)

                    conn_ss = get_db()
                    try:
                        with conn_ss.cursor() as c_ss:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_ss.execute("SELECT * FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_ss.execute("SELECT * FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_row = c_ss.fetchone() or {}
                            if u_row:
                                cur_uid = u_row["id"]

                            if hid <= 0:
                                c_ss.execute("SELECT id FROM player_ninjas WHERE user_id = %s ORDER BY is_main DESC, id ASC LIMIT 1", (cur_uid,))
                                pn_row = c_ss.fetchone()
                                if pn_row:
                                    hid = int(pn_row["id"])

                            now_sec = int(time.time())
                            today_str = today_wib_str()

                            if s_cat == 1:
                                # === SUMMON SCHOOL (Building 5 - TongLingXueYuanScene) ===
                                c_ss.execute("SELECT * FROM player_buildings WHERE user_id = %s AND building_id = 5", (cur_uid,))
                                pb5 = c_ss.fetchone()
                                free_draws5 = 1
                                if pb5 and pb5.get("last_free_date") == today_str:
                                    free_draws5 = int(pb5.get("free_draws") if pb5.get("free_draws") is not None else 1)

                                if st_type == 0:
                                    if free_draws5 > 0:
                                        free_draws5 -= 1
                                        c_ss.execute("""
                                            INSERT INTO player_buildings (user_id, building_id, level, last_basic_time, free_draws, last_free_date)
                                            VALUES (%s, 5, 10, %s, %s, %s)
                                            ON DUPLICATE KEY UPDATE last_basic_time = %s, free_draws = %s, last_free_date = %s
                                        """, (cur_uid, now_sec, free_draws5, today_str, now_sec, free_draws5, today_str))
                                    else:
                                        gold_cost = 98
                                        cur_gold = int(u_row.get("gold") or 0)
                                        if cur_gold >= gold_cost:
                                            c_ss.execute("UPDATE users SET gold = gold - %s WHERE id = %s", (gold_cost, cur_uid))
                                else:
                                    gold_cost = 298
                                    cur_gold = int(u_row.get("gold") or 0)
                                    if cur_gold >= gold_cost:
                                        c_ss.execute("UPDATE users SET gold = gold - %s WHERE id = %s", (gold_cost, cur_uid))

                                c_ss.execute("""
                                    SELECT pn.ninja_id, pn.summon_jutsu_id, pn.jutsu_sstar, mn.special_jutsu_id
                                    FROM player_ninjas pn
                                    LEFT JOIN master_ninjas mn ON mn.id = pn.ninja_id
                                    WHERE pn.id = %s AND pn.user_id = %s
                                """, (hid, cur_uid))
                                pn_sum = c_ss.fetchone() or {}
                                cur_sum_sid = int(pn_sum.get("summon_jutsu_id") or 0)
                                if cur_sum_sid <= 0:
                                    _, sum_init, _ = get_role_starter_skills(pn_sum.get("ninja_id"), pn_sum.get("special_jutsu_id") or 0)
                                    if sum_init > 0:
                                        cur_sum_sid = sum_init
                                        c_ss.execute("UPDATE player_ninjas SET summon_jutsu_id = %s WHERE id = %s AND user_id = %s", (cur_sum_sid, hid, cur_uid))

                                new_skill_id = roll_school_skill(1, st_type, [cur_sum_sid] if cur_sum_sid > 0 else [])
                                sk_meta = SKILL_BY_ID.get(new_skill_id) or {}
                                print(f"[+] SummonSchool studySkill: rolled summon {new_skill_id} ({sk_meta.get('alt', 'Summon')}, imgTls={sk_meta.get('imgTls')}) for user {cur_uid} (hid={hid})", flush=True)

                                if cur_sum_sid <= 0:
                                    sstar_d = parse_sstar_dict(pn_sum.get("jutsu_sstar"))
                                    sstar_d["1-0"] = 0
                                    c_ss.execute(
                                        "UPDATE player_ninjas SET summon_jutsu_id = %s, pending_jutsu_id = 0, jutsu_sstar = %s WHERE id = %s AND user_id = %s",
                                        (new_skill_id, json.dumps(sstar_d), hid, cur_uid)
                                    )
                                    conn_ss.commit()
                                    oper_param = {"sid": new_skill_id, "replace": 0}
                                    lesson_payload = {"pending": None}
                                else:
                                    c_ss.execute("UPDATE player_ninjas SET pending_jutsu_id = 0 WHERE user_id = %s", (cur_uid,))
                                    c_ss.execute("UPDATE player_ninjas SET pending_jutsu_id = %s WHERE id = %s AND user_id = %s", (new_skill_id, hid, cur_uid))
                                    conn_ss.commit()
                                    oper_param = {
                                        "sid": new_skill_id,
                                        "replace": 1,
                                        "idList": [new_skill_id, cur_sum_sid]
                                    }
                                    lesson_payload = {
                                        "pending": {
                                            "hid": hid,
                                            "idx": 0,
                                            "type": 1,
                                            "sid": new_skill_id,
                                            "currentSid": cur_sum_sid
                                        }
                                    }

                            else:
                                # === NINJUTSU SCHOOL (Building 2 - NinJaSchoolScene) ===
                                c_ss.execute("SELECT * FROM player_buildings WHERE user_id = %s AND building_id = 2", (cur_uid,))
                                pb2 = c_ss.fetchone()

                                free_draws = 5
                                if pb2 and pb2.get("last_free_date") == today_str:
                                    free_draws = int(pb2.get("free_draws") if pb2.get("free_draws") is not None else 5)

                                if st_type == 0:
                                    if free_draws > 0:
                                        free_draws -= 1
                                        c_ss.execute("""
                                            INSERT INTO player_buildings (user_id, building_id, level, last_basic_time, free_draws, last_free_date)
                                            VALUES (%s, 2, 10, %s, %s, %s)
                                            ON DUPLICATE KEY UPDATE last_basic_time = %s, free_draws = %s, last_free_date = %s
                                        """, (cur_uid, now_sec, free_draws, today_str, now_sec, free_draws, today_str))
                                    else:
                                        silver_cost = 30000
                                        cur_silv = int(u_row.get("silver") or 0)
                                        if cur_silv >= silver_cost:
                                            c_ss.execute("UPDATE users SET silver = silver - %s WHERE id = %s", (silver_cost, cur_uid))
                                else:
                                    gold_cost = 50
                                    cur_gold = int(u_row.get("gold") or 0)
                                    if cur_gold >= gold_cost:
                                        c_ss.execute("UPDATE users SET gold = gold - %s WHERE id = %s", (gold_cost, cur_uid))

                                # Read current 5 slots + starter Ninjutsu accurately (0 = empty)
                                c_ss.execute("""
                                    SELECT pn.ninja_id, pn.jutsu_slot_1, pn.jutsu_slot_2, pn.jutsu_slot_3, pn.jutsu_slot_4, pn.jutsu_slot_5,
                                           mn.special_jutsu_id
                                    FROM player_ninjas pn
                                    LEFT JOIN master_ninjas mn ON mn.id = pn.ninja_id
                                    WHERE pn.id = %s AND pn.user_id = %s
                                """, (hid, cur_uid))
                                pn_slots = c_ss.fetchone() or {}
                                slots = [int(pn_slots.get(f"jutsu_slot_{k}") or 0) for k in range(1, 6)]
                                nin_init, _, _ = get_role_starter_skills(pn_slots.get("ninja_id"), pn_slots.get("special_jutsu_id") or 0)
                                if all(v == 0 for v in slots) and nin_init > 0:
                                    slots[0] = nin_init
                                    c_ss.execute("UPDATE player_ninjas SET jutsu_slot_1 = %s WHERE id = %s AND user_id = %s", (nin_init, hid, cur_uid))

                                owned_sids = [s for s in slots if s > 0]
                                new_skill_id = roll_school_skill(0, st_type, owned_sids)
                                sk_meta = SKILL_BY_ID.get(new_skill_id) or {}
                                print(f"[+] NinjutsuSchool studySkill: rolled ninjutsu {new_skill_id} ({sk_meta.get('alt', 'Ninjutsu')}) for user {cur_uid} (hid={hid})", flush=True)

                                # Determine unlocked slot count (4 slots normally; 5 slots when vip_level >= unlockSkillLv=3)
                                vip_lv = int(u_row.get("vip_level") or 0)
                                unlocked_count = 5 if vip_lv >= 3 else 4

                                empty_slot_idx = -1
                                for s_idx in range(unlocked_count):
                                    if slots[s_idx] == 0:
                                        empty_slot_idx = s_idx
                                        break

                                if empty_slot_idx >= 0:
                                    # Empty slot available -> equip directly, NO Replace dialog!
                                    target_col = f"jutsu_slot_{empty_slot_idx + 1}"
                                    c_ss.execute(f"UPDATE player_ninjas SET {target_col} = %s, pending_jutsu_id = 0 WHERE id = %s AND user_id = %s", (new_skill_id, hid, cur_uid))
                                    conn_ss.commit()
                                    oper_param = {
                                        "sid": new_skill_id,
                                        "replace": 0
                                    }
                                    lesson_payload = {"pending": None}
                                    print(f"[+] studySkill: equipped {new_skill_id} directly into empty {target_col} on hid={hid}", flush=True)
                                else:
                                    # All unlocked slots are genuinely full -> hold pending skill and open Replace dialog!
                                    c_ss.execute("UPDATE player_ninjas SET pending_jutsu_id = 0 WHERE user_id = %s", (cur_uid,))
                                    c_ss.execute("UPDATE player_ninjas SET pending_jutsu_id = %s WHERE id = %s AND user_id = %s", (new_skill_id, hid, cur_uid))
                                    conn_ss.commit()
                                    rep_idx = idx if 0 <= idx < unlocked_count else 0
                                    current_sid = slots[rep_idx] or slots[0]
                                    oper_param = {
                                        "sid": new_skill_id,
                                        "replace": 1,
                                        "idList": [new_skill_id, current_sid]
                                    }
                                    lesson_payload = {
                                        "pending": {
                                            "hid": hid,
                                            "idx": rep_idx,
                                            "type": 0,
                                            "sid": new_skill_id,
                                            "currentSid": current_sid
                                        }
                                    }
                                    print(f"[+] studySkill: all {unlocked_count} slots full on hid={hid}, prompting replace for {new_skill_id}", flush=True)

                            up_data = get_player_full_data(cur_uid)

                            await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))

                            reply = {
                                "type": 29,
                                "source": {
                                    "operResult": {
                                        "type": 3,
                                        "res": 0,
                                        "success": True,
                                        "param": oper_param
                                    },
                                    "skillLesson": lesson_payload,
                                    "buildings": up_data["buildings"],
                                    "player": up_data["player"],
                                    "heros": up_data["heros"],
                                    "energyRegen": up_data["energyRegen"]
                                },
                                "timeStamp": now_ms()
                            }
                            await websocket.send(json.dumps(reply))
                    finally:
                        conn_ss.close()

                elif isinstance(source, dict) and "replaceSkill" in source:
                    r_info = source["replaceSkill"]
                    r_hid = 0
                    r_idx = 0
                    r_sid = 0
                    if isinstance(r_info, dict):
                        r_hid = int(r_info.get("key", r_info.get("hid", 0)) or 0)
                        r_idx = int(r_info.get("idx", 0) or 0)
                        r_sid = int(r_info.get("sid", 0) or 0)

                    print(f"[*] Received replaceSkill: hid={r_hid}, idx={r_idx}, sid={r_sid} from {current_user}", flush=True)
                    conn_rs = get_db()
                    try:
                        with conn_rs.cursor() as c_rs:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_rs.execute("SELECT id FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_rs.execute("SELECT id FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_row = c_rs.fetchone()
                            if u_row:
                                cur_uid = u_row["id"]

                            if r_hid <= 0 or r_sid <= 0:
                                c_rs.execute("SELECT id, pending_jutsu_id FROM player_ninjas WHERE user_id = %s AND pending_jutsu_id > 0 LIMIT 1", (cur_uid,))
                                pend_row = c_rs.fetchone()
                                if pend_row:
                                    if r_hid <= 0:
                                        r_hid = int(pend_row["id"])
                                    if r_sid <= 0:
                                        r_sid = int(pend_row["pending_jutsu_id"] or 0)

                            if r_hid <= 0:
                                c_rs.execute("SELECT id FROM player_ninjas WHERE user_id = %s ORDER BY is_main DESC, id ASC LIMIT 1", (cur_uid,))
                                pn_row = c_rs.fetchone()
                                if pn_row:
                                    r_hid = int(pn_row["id"])

                            gained_sp = 0
                            if r_sid > 0 and r_hid > 0:
                                new_sk_type = int((SKILL_BY_ID.get(r_sid) or {}).get("type", 0))
                                if new_sk_type == 1:
                                    target_col = "summon_jutsu_id"
                                    sstar_key = "1-0"
                                elif new_sk_type == 3:
                                    target_col = "biju_jutsu_id"
                                    sstar_key = "3-0"
                                else:
                                    slot_num = (r_idx + 1) if 0 <= r_idx <= 4 else 1
                                    target_col = f"jutsu_slot_{slot_num}"
                                    sstar_key = f"0-{slot_num - 1}"

                                # Read old replaced skill & its star upgrades so we automatically convert the replaced skill into SP!
                                c_rs.execute(f"SELECT {target_col} AS old_sid, jutsu_sstar FROM player_ninjas WHERE id = %s AND user_id = %s", (r_hid, cur_uid))
                                old_row = c_rs.fetchone() or {}
                                old_sid = int(old_row.get("old_sid") or 0)
                                sstar_dict = parse_sstar_dict(old_row.get("jutsu_sstar"))
                                old_steps = int(sstar_dict.get(sstar_key, 0) or 0)
                                if old_sid > 0:
                                    gained_sp = calc_jutsu_sp_gain(c_rs, old_sid, old_steps)
                                # Reset star progress on that slot for the newly equipped skill
                                sstar_dict[sstar_key] = 0
                                c_rs.execute(
                                    f"UPDATE player_ninjas SET {target_col} = %s, pending_jutsu_id = 0, jutsu_sstar = %s WHERE id = %s AND user_id = %s",
                                    (r_sid, json.dumps(sstar_dict), r_hid, cur_uid)
                                )
                                if gained_sp > 0:
                                    c_rs.execute("UPDATE users SET spoint = COALESCE(spoint, 0) + %s WHERE id = %s", (gained_sp, cur_uid))
                                    print(f"[+] replaceSkill ({target_col}): converted old skill {old_sid} into +{gained_sp} SP for user {cur_uid}", flush=True)
                            else:
                                c_rs.execute("UPDATE player_ninjas SET pending_jutsu_id = 0 WHERE user_id = %s", (cur_uid,))
                            conn_rs.commit()

                            up_data = get_player_full_data(cur_uid)

                            await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))

                            # IMPORTANT: "player" MUST come BEFORE "heros" so UserData.spoint updates BEFORE NinJaSchoolScene.onChangeRoleData refreshes spointTF!
                            src_payload = {
                                "operResult": {
                                    "type": 17,
                                    "res": 0,
                                    "success": True,
                                    "param": {"sid": r_sid}
                                },
                                "skillLesson": {
                                    "pending": None
                                },
                                "player": up_data["player"],
                                "heros": up_data["heros"]
                            }
                            if gained_sp > 0:
                                src_payload["nhPopup"] = {"sp": gained_sp}

                            reply = {
                                "type": 29,
                                "source": src_payload,
                                "timeStamp": now_ms()
                            }
                            await websocket.send(json.dumps(reply))
                    finally:
                        conn_rs.close()

                elif isinstance(source, dict) and "giveupSkill" in source:
                    # "Change to SP" / Cancel button when slots are full -> converts pending_jutsu_id into Specialization Points (SP)!
                    print(f"[*] Received giveupSkill (Change to SP) from {current_user}", flush=True)
                    gained_sp = 0
                    cur_uid = 1
                    conn_gu = get_db()
                    try:
                        with conn_gu.cursor() as c_gu:
                            if str(current_user).isdigit():
                                cur_uid = int(current_user)
                            else:
                                c_gu.execute("SELECT id FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                                gu_u = c_gu.fetchone()
                                if gu_u:
                                    cur_uid = int(gu_u["id"])

                            c_gu.execute("SELECT id, pending_jutsu_id FROM player_ninjas WHERE user_id = %s AND pending_jutsu_id > 0 LIMIT 1", (cur_uid,))
                            pend_row = c_gu.fetchone()
                            if pend_row:
                                pend_sid = int(pend_row.get("pending_jutsu_id") or 0)
                                if pend_sid > 0:
                                    gained_sp = calc_jutsu_sp_gain(c_gu, pend_sid, 0)
                                    if gained_sp > 0:
                                        c_gu.execute("UPDATE users SET spoint = COALESCE(spoint, 0) + %s WHERE id = %s", (gained_sp, cur_uid))
                                        print(f"[+] giveupSkill (Change to SP): converted skill {pend_sid} into +{gained_sp} SP for user {cur_uid}", flush=True)

                            c_gu.execute("UPDATE player_ninjas SET pending_jutsu_id = 0 WHERE user_id = %s", (cur_uid,))
                            conn_gu.commit()
                            up_data = get_player_full_data(cur_uid)
                    finally:
                        conn_gu.close()

                    await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                    # IMPORTANT: include BOTH "player" and "heros" with "player" FIRST so NinJaSchoolScene.onChangeRoleData updates spointTF live on screen!
                    src_payload = {
                        "operResult": {
                            "type": 17,
                            "res": 0,
                            "success": True
                        },
                        "skillLesson": {
                            "pending": None
                        },
                        "player": up_data["player"],
                        "heros": up_data["heros"]
                    }
                    if gained_sp > 0:
                        src_payload["nhPopup"] = {"sp": gained_sp}

                    reply = {
                        "type": 29,
                        "source": src_payload,
                        "timeStamp": now_ms()
                    }
                    await websocket.send(json.dumps(reply))

                elif isinstance(source, dict) and "forgetSkill" in source:
                    f_info = source["forgetSkill"]
                    f_hid = 0
                    f_idx = 0
                    f_type = 0
                    if isinstance(f_info, dict):
                        f_hid = int(f_info.get("hid", f_info.get("key", 0)) or 0)
                        f_idx = int(f_info.get("idx", 0) or 0)
                        f_type = int(f_info.get("type", 0) or 0)
                    print(f"[*] Received forgetSkill: hid={f_hid}, idx={f_idx}, type={f_type} from {current_user}", flush=True)
                    gained_sp = 0
                    conn_fs = get_db()
                    try:
                        with conn_fs.cursor() as c_fs:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_fs.execute("SELECT id FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_fs.execute("SELECT id FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_row = c_fs.fetchone()
                            if u_row:
                                cur_uid = u_row["id"]
                            if f_hid > 0:
                                slot_col = None
                                sstar_key = None
                                if f_type == 1:
                                    slot_col = "summon_jutsu_id"
                                    sstar_key = "1-0"
                                elif f_type == 3:
                                    slot_col = "biju_jutsu_id"
                                    sstar_key = "3-0"
                                elif 0 <= f_idx <= 4:
                                    slot_col = f"jutsu_slot_{f_idx + 1}"
                                    sstar_key = f"0-{f_idx}"

                                if slot_col and sstar_key:
                                    c_fs.execute(f"SELECT {slot_col} AS old_sid, jutsu_sstar FROM player_ninjas WHERE id = %s AND user_id = %s", (f_hid, cur_uid))
                                    old_row = c_fs.fetchone() or {}
                                    old_sid = int(old_row.get("old_sid") or 0)
                                    sstar_dict = parse_sstar_dict(old_row.get("jutsu_sstar"))
                                    old_steps = int(sstar_dict.get(sstar_key, 0) or 0)
                                    if old_sid > 0:
                                        gained_sp = calc_jutsu_sp_gain(c_fs, old_sid, old_steps)
                                    sstar_dict[sstar_key] = 0
                                    c_fs.execute(
                                        f"UPDATE player_ninjas SET {slot_col} = 0, jutsu_sstar = %s WHERE id = %s AND user_id = %s",
                                        (json.dumps(sstar_dict), f_hid, cur_uid)
                                    )
                                    if gained_sp > 0:
                                        c_fs.execute("UPDATE users SET spoint = COALESCE(spoint, 0) + %s WHERE id = %s", (gained_sp, cur_uid))
                                    conn_fs.commit()
                            up_data = get_player_full_data(cur_uid)
                            await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                            src_payload = {
                                "operResult": {
                                    "type": 1,
                                    "res": 0,
                                    "success": True
                                },
                                "player": up_data["player"],
                                "heros": up_data["heros"]
                            }
                            if gained_sp > 0:
                                src_payload["nhPopup"] = {"sp": gained_sp}
                            reply = {
                                "type": 29,
                                "source": src_payload,
                                "timeStamp": now_ms()
                            }
                            await websocket.send(json.dumps(reply))
                    finally:
                        conn_fs.close()

                elif isinstance(source, dict) and "upSkill" in source:
                    # Upgrade equipped Ninjutsu / Summon / Biju star & quality using Specialization Points (SP / spoint)!
                    u_info = source["upSkill"]
                    u_hid = 0
                    u_idx = 0
                    u_type = 0
                    if isinstance(u_info, dict):
                        u_hid = int(u_info.get("hid", u_info.get("key", 0)) or 0)
                        u_idx = int(u_info.get("idx", 0) or 0)
                        u_type = int(u_info.get("type", 0) or 0)
                    print(f"[*] Received upSkill: hid={u_hid}, idx={u_idx}, type={u_type} from {current_user}", flush=True)

                    conn_us = get_db()
                    try:
                        with conn_us.cursor() as c_us:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_us.execute("SELECT * FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_us.execute("SELECT * FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_row = c_us.fetchone() or {}
                            if u_row:
                                cur_uid = int(u_row["id"])

                            if u_hid <= 0:
                                c_us.execute("SELECT id FROM player_ninjas WHERE user_id = %s ORDER BY is_main DESC, id ASC LIMIT 1", (cur_uid,))
                                pn_first = c_us.fetchone()
                                if pn_first:
                                    u_hid = int(pn_first["id"])

                            c_us.execute("SELECT * FROM player_ninjas WHERE id = %s AND user_id = %s", (u_hid, cur_uid))
                            pn_row = c_us.fetchone() or {}
                            target_sid = 0
                            sstar_key = f"{u_type}-{u_idx}"
                            if u_type == 0 and 0 <= u_idx <= 4:
                                target_sid = int(pn_row.get(f"jutsu_slot_{u_idx + 1}") or 0)
                                sstar_key = f"0-{u_idx}"
                            elif u_type == 1:
                                target_sid = int(pn_row.get("summon_jutsu_id") or 0)
                                sstar_key = "1-0"
                            elif u_type == 3:
                                target_sid = int(pn_row.get("biju_jutsu_id") or 0)
                                sstar_key = "3-0"

                            sstar_dict = parse_sstar_dict(pn_row.get("jutsu_sstar"))
                            cur_steps = max(0, int(sstar_dict.get(sstar_key, 0) or 0))

                            up_ok = False
                            if target_sid > 0:
                                sk_tbl = SKILL_BY_ID.get(target_sid) or {}
                                if sk_tbl.get("quality"):
                                    base_q = max(1, min(8, int(sk_tbl.get("quality") or 2)))
                                else:
                                    c_us.execute("SELECT quality FROM master_jutsus WHERE id = %s LIMIT 1", (target_sid,))
                                    mj_row = c_us.fetchone()
                                    base_q = max(1, min(8, int((mj_row or {}).get("quality") or 2)))
                                cur_q = min(8, base_q + (cur_steps // 4))
                                cur_star = cur_steps % 4

                                # Match client __nh_make_1452 cost formula: compute (next_q, next_star) -> QualityRef[next_q].spV[next_star]
                                if not (cur_q >= 8 and cur_star >= 3):
                                    next_star = cur_star + 1
                                    next_q = cur_q
                                    if next_star % 4 == 0:
                                        next_q = cur_q + 1
                                        next_star = 0
                                    sp_cost = int(QUALITY_REF_SPV.get(min(9, next_q), QUALITY_REF_SPV[9])[min(3, next_star)])
                                    cur_sp = int(u_row.get("spoint") or 0)
                                    if cur_sp >= sp_cost:
                                        sstar_dict[sstar_key] = cur_steps + 1
                                        c_us.execute("UPDATE users SET spoint = spoint - %s WHERE id = %s", (sp_cost, cur_uid))
                                        c_us.execute("UPDATE player_ninjas SET jutsu_sstar = %s WHERE id = %s AND user_id = %s", (json.dumps(sstar_dict), u_hid, cur_uid))
                                        conn_us.commit()
                                        up_ok = True
                                        print(f"[+] upSkill success: hid={u_hid}, sid={target_sid}, key={sstar_key}, steps={cur_steps + 1}, cost={sp_cost} SP", flush=True)

                            up_data = get_player_full_data(cur_uid)
                            await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                            reply = {
                                "type": 29,
                                "source": {
                                    "operResult": {
                                        "type": 25 if up_ok else 1,
                                        "res": 0 if up_ok else 1,
                                        "success": up_ok,
                                        "param": target_sid
                                    },
                                    "player": up_data["player"],
                                    "heros": up_data["heros"]
                                },
                                "timeStamp": now_ms()
                            }
                            await websocket.send(json.dumps(reply))
                    finally:
                        conn_us.close()

                elif isinstance(source, dict) and "transferSummon" in source:
                    # Summon School "Transfer" button: swap summon_jutsu_id & sstar["1-0"] between srcId and tarId
                    ts_info = source.get("transferSummon") or {}
                    src_hid = int(ts_info.get("srcId") or 0) if isinstance(ts_info, dict) else 0
                    tar_hid = int(ts_info.get("tarId") or 0) if isinstance(ts_info, dict) else 0
                    print(f"[*] Received transferSummon: srcId={src_hid}, tarId={tar_hid} from {current_user}", flush=True)

                    conn_ts = get_db()
                    try:
                        with conn_ts.cursor() as c_ts:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_ts.execute("SELECT * FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_ts.execute("SELECT * FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_row = c_ts.fetchone() or {}
                            if u_row:
                                cur_uid = int(u_row["id"])

                            ts_res = {"ok": 0, "msg": "Invalid ninja selection"}
                            if src_hid > 0 and tar_hid > 0 and src_hid != tar_hid:
                                c_ts.execute("SELECT id, summon_jutsu_id, jutsu_sstar FROM player_ninjas WHERE id = %s AND user_id = %s", (src_hid, cur_uid))
                                src_row = c_ts.fetchone()
                                c_ts.execute("SELECT id, summon_jutsu_id, jutsu_sstar FROM player_ninjas WHERE id = %s AND user_id = %s", (tar_hid, cur_uid))
                                tar_row = c_ts.fetchone()
                                if src_row and tar_row:
                                    src_sid = int(src_row.get("summon_jutsu_id") or 0)
                                    tar_sid = int(tar_row.get("summon_jutsu_id") or 0)
                                    if src_sid <= 0:
                                        ts_res = {"ok": 0, "msg": "Source ninja has no Summon skill"}
                                    else:
                                        src_sstar = parse_sstar_dict(src_row.get("jutsu_sstar"))
                                        tar_sstar = parse_sstar_dict(tar_row.get("jutsu_sstar"))
                                        src_steps = max(0, int(src_sstar.get("1-0", 0) or 0))
                                        tar_steps = max(0, int(tar_sstar.get("1-0", 0) or 0))

                                        base_q = max(1, min(8, int((SKILL_BY_ID.get(src_sid) or {}).get("quality") or 1)))
                                        eff_q = min(8, base_q + (src_steps // 4))
                                        cost_table = [0, 5, 10, 30, 500, 1000, 1250, 1500]
                                        gold_cost = cost_table[eff_q - 1]
                                        cur_gold = int(u_row.get("gold") or 0)

                                        if cur_gold < gold_cost:
                                            ts_res = {"ok": 0, "msg": f"Not enough Gold ({gold_cost} required)"}
                                        else:
                                            if gold_cost > 0:
                                                c_ts.execute("UPDATE users SET gold = gold - %s WHERE id = %s", (gold_cost, cur_uid))
                                            src_sstar["1-0"] = tar_steps if tar_sid > 0 else 0
                                            tar_sstar["1-0"] = src_steps
                                            c_ts.execute(
                                                "UPDATE player_ninjas SET summon_jutsu_id = %s, jutsu_sstar = %s WHERE id = %s AND user_id = %s",
                                                (tar_sid, json.dumps(src_sstar), src_hid, cur_uid)
                                            )
                                            c_ts.execute(
                                                "UPDATE player_ninjas SET summon_jutsu_id = %s, jutsu_sstar = %s WHERE id = %s AND user_id = %s",
                                                (src_sid, json.dumps(tar_sstar), tar_hid, cur_uid)
                                            )
                                            conn_ts.commit()
                                            ts_res = {"ok": 1, "sid": src_sid, "gold": gold_cost}
                                            print(f"[+] transferSummon: moved summon {src_sid} from hid={src_hid} to hid={tar_hid} (-{gold_cost} gold)", flush=True)

                            up_data = get_player_full_data(cur_uid)
                            await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                            reply = {
                                "type": 29,
                                "source": {
                                    "player": up_data["player"],
                                    "heros": up_data["heros"],
                                    "nhSummonTransfer": ts_res
                                },
                                "timeStamp": now_ms()
                            }
                            await websocket.send(json.dumps(reply))
                    finally:
                        conn_ts.close()

                elif isinstance(source, dict) and "setPlayerLevel" in source:
                    target_lv = 1
                    try:
                        target_lv = max(1, int(source.get("setPlayerLevel") or 1))
                    except Exception:
                        target_lv = 1
                    print(f"[*] Received setPlayerLevel={target_lv} from {current_user}", flush=True)
                    conn_pl = get_db()
                    try:
                        with conn_pl.cursor() as c_pl:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_pl.execute("SELECT id, level FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_pl.execute("SELECT id, level FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_pl = c_pl.fetchone()
                            if u_pl:
                                cur_uid = int(u_pl["id"])
                                new_lv = max(int(u_pl.get("level") or 1), target_lv)
                                c_pl.execute("UPDATE users SET level = %s WHERE id = %s", (new_lv, cur_uid))
                                conn_pl.commit()
                            up_data = get_player_full_data(cur_uid)
                            await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                            await websocket.send(json.dumps({
                                "type": 29,
                                "source": {
                                    "player": up_data["player"]
                                },
                                "timeStamp": now_ms()
                            }))
                    finally:
                        conn_pl.close()

                elif isinstance(source, dict) and any(k in source for k in ("setAdvStagePass", "PVE", "passAdvStage", "advStagePass", "sweep")):
                    pve_key = next(k for k in ("setAdvStagePass", "PVE", "passAdvStage", "advStagePass", "sweep") if k in source)
                    pass_data = source.get(pve_key)
                    print(f"[*] Received {pve_key} stage pass: {pass_data} from {current_user}", flush=True)

                    is_tutorial_pass = pve_key in ("setAdvStagePass", "passAdvStage", "advStagePass")
                    is_sweep = (pve_key == "sweep")
                    sweep_count = 1
                    adv_type = 1
                    ch = 1
                    st = 1

                    if isinstance(pass_data, dict):
                        adv_type = int(pass_data.get("type") or pass_data.get("currentAdventType") or 1)
                        ch = int(pass_data.get("currentChpater") or pass_data.get("chapter") or pass_data.get("ch") or 1)
                        st = int(pass_data.get("currentStage") or pass_data.get("stage") or pass_data.get("st") or 1)
                        if int(pass_data.get("sweep") or 0) >= 1:
                            is_sweep = True
                            sweep_count = max(1, min(10, int(pass_data.get("sweep") or 1)))
                    elif isinstance(pass_data, list) and len(pass_data) >= 2:
                        ch = int(pass_data[0])
                        st = int(pass_data[1])
                    elif isinstance(pass_data, (int, float)) or (isinstance(pass_data, str) and pass_data.strip().isdigit()):
                        stage_id_val = int(str(pass_data).strip())
                        tbl_row = ADVENTURE_BY_ID.get(stage_id_val)
                        if tbl_row:
                            adv_type = int(tbl_row.get("type") or 1)
                            ch = int(tbl_row.get("chapter") or 1)
                            st = int(tbl_row.get("stage") or stage_id_val)
                        else:
                            ch = 1
                            st = max(1, stage_id_val)

                    conn_adv = get_db()
                    try:
                        with conn_adv.cursor() as c_adv:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_adv.execute("SELECT * FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_adv.execute("SELECT * FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_row = c_adv.fetchone() or {}
                            if u_row:
                                cur_uid = int(u_row["id"])

                            # Lookup stage metadata from Adventure.js first, fallback to SQL master_adventures
                            tbl_stage = ADVENTURE_BY_STAGE.get((adv_type, ch, st))
                            c_adv.execute("SELECT * FROM master_adventures WHERE chapter = %s AND stage = %s LIMIT 1", (ch, st))
                            adv_info = c_adv.fetchone() or {}

                            unit_exp = int((tbl_stage or {}).get("exp") or adv_info.get("exp") or 5)
                            unit_rxp = int((tbl_stage or {}).get("rxp") or adv_info.get("rxp") or 100)
                            unit_silver = int((tbl_stage or {}).get("silver") or adv_info.get("silver") or 100)
                            unit_energy = int((tbl_stage or {}).get("energy") or adv_info.get("energy_cost") or 5)

                            mult = sweep_count if is_sweep else 1
                            exp_gain = unit_exp * mult
                            rxp_gain = unit_rxp * mult
                            silver_gain = unit_silver * mult
                            energy_cost = unit_energy * mult

                            # Pre-fetch current player state & deployed team (`mars`: Slot 1, Slot 2, Slot 3) BEFORE saving
                            pre_data = get_player_full_data(cur_uid)
                            h_map_pre = pre_data["heros"].get("heros", {})
                            mars_list_pre = pre_data["heros"].get("mars", [])

                            pve_win = 1
                            player_roles = []
                            enemy_roles = []
                            combat_steps = []

                            if not is_tutorial_pass and not is_sweep:
                                # Build 3v3 teams using the player's actual deployed ninjas (`mars`: Slot 1, Slot 2, Slot 3)
                                raw_enemy_str = str((tbl_stage or {}).get("enemy") or adv_info.get("enemy") or "30")
                                raw_e_lv_str = str((tbl_stage or {}).get("level") or "")
                                enemy_ids = [int(tok) for tok in re.split(r"[^0-9]+", raw_enemy_str) if tok.isdigit() and 1 <= int(tok) <= 221]
                                if not enemy_ids:
                                    enemy_ids = [30]
                                e_lvs = [max(1, int(tok)) for tok in re.findall(r"-?\d+", raw_e_lv_str)]

                                p_fighters_sim = []
                                for m_hid in mars_list_pre:
                                    if m_hid and str(m_hid) in h_map_pre:
                                        h_obj = h_map_pre[str(m_hid)]
                                        raw_sk = [int(s) for s in (h_obj.get("skills") or []) if int(s) > 0][:5]
                                        atk_sk = [s for s in raw_sk if is_offensive_attack_skill(s)]
                                        if not raw_sk:
                                            raw_sk = [2000]
                                        if not atk_sk:
                                            atk_sk = [2000]
                                        p_fighters_sim.append({
                                            "hid": int(m_hid),
                                            "id": int(h_obj["id"]),
                                            "hp": max(120, int(h_obj["hp"])),
                                            "att": max(45, int(h_obj.get("att") or 80)),
                                            "def": max(20, int(h_obj.get("def") or 50)),
                                            "skillList": raw_sk,
                                            "atkSkills": atk_sk,
                                            "lv": int(h_obj["lv"]),
                                            "exp": int(h_obj["exp"])
                                        })

                                if not p_fighters_sim:
                                    p_fighters_sim.append({
                                        "hid": 0,
                                        "id": 17,
                                        "hp": 600,
                                        "att": 110,
                                        "def": 60,
                                        "skillList": [1092],
                                        "atkSkills": [1092],
                                        "lv": max(1, int(u_row.get("level") or 1)),
                                        "exp": 0
                                    })

                                e_fighters_sim = []
                                for idx_e, e_id in enumerate(enemy_ids[:3]):
                                    e_lv = e_lvs[idx_e] if idx_e < len(e_lvs) else max(1, (ch - 1) * 8 + st)
                                    e_role = ROLE_BY_ID.get(e_id) or {}
                                    e_raw_sk = str(e_role.get("skill") or "").split("|")[0].strip()
                                    e_sig_sid = int(e_raw_sk) if (e_raw_sk.isdigit() and is_offensive_attack_skill(int(e_raw_sk))) else 2000
                                    e_sk_list = [e_sig_sid] if e_sig_sid != 2000 else [2000]
                                    e_hp = max(140, 95 + e_lv * 36 + (180 if adv_type == 2 else 0))
                                    e_att = max(22, 18 + e_lv * 9 + (25 if adv_type == 2 else 0))
                                    e_def = max(10, 10 + e_lv * 6)
                                    enemy_roles.append({
                                        "id": e_id,
                                        "hp": e_hp,
                                        "skillList": e_sk_list
                                    })
                                    e_fighters_sim.append({
                                        "id": e_id,
                                        "hp": e_hp,
                                        "att": e_att,
                                        "def": e_def,
                                        "atkSkills": e_sk_list
                                    })

                                # Simulate turn-by-turn 3v3 combat using all deployed player ninjas vs stage enemies
                                p_idx = 0
                                e_idx = 0
                                p_rem_hp = p_fighters_sim[0]["hp"]
                                e_rem_hp = e_fighters_sim[0]["hp"]
                                turn_count = 0

                                while p_idx < len(p_fighters_sim) and e_idx < len(e_fighters_sim) and turn_count < 60:
                                    p_cur = p_fighters_sim[p_idx]
                                    e_cur = e_fighters_sim[e_idx]

                                    # Player ninja attacks (cast signature/equipped jutsu on opening/even turns, common attack otherwise)
                                    use_p_sid = p_cur["atkSkills"][(turn_count // 2) % len(p_cur["atkSkills"])] if (turn_count % 2 == 0) else 2000
                                    sk_mult = 1.45 if use_p_sid != 2000 else 1.0
                                    raw_p_dmg = int(max(35, (p_cur["att"] * sk_mult) - (e_cur["def"] * 0.35)))
                                    is_crit = (turn_count % 3 == 0)
                                    if is_crit:
                                        raw_p_dmg = int(raw_p_dmg * 1.25)
                                    p_dmg = min(e_rem_hp, max(25, raw_p_dmg))
                                    e_rem_hp -= p_dmg

                                    combat_steps.append({
                                        "idx": 0,
                                        "when": 2,
                                        "sid": int(use_p_sid),
                                        "ahp": 0,
                                        "bhp": -int(p_dmg),
                                        "status": 3 if is_crit else 1
                                    })
                                    turn_count += 1

                                    if e_rem_hp <= 0:
                                        combat_steps.append({"idx": 1, "when": 6})
                                        e_idx += 1
                                        if e_idx < len(e_fighters_sim):
                                            e_rem_hp = e_fighters_sim[e_idx]["hp"]
                                        continue

                                    # Enemy counter-turn
                                    use_e_sid = e_cur["atkSkills"][0] if (turn_count % 3 == 1 and e_cur["atkSkills"]) else 2000
                                    e_mult = 1.2 if use_e_sid != 2000 else 1.0
                                    raw_e_dmg = int(max(12, (e_cur["att"] * e_mult) - (p_cur["def"] * 0.45)))
                                    e_dmg = min(p_rem_hp, max(10, raw_e_dmg))
                                    p_rem_hp -= e_dmg

                                    combat_steps.append({
                                        "idx": 1,
                                        "when": 2,
                                        "sid": int(use_e_sid),
                                        "ahp": 0,
                                        "bhp": -int(e_dmg),
                                        "status": 1
                                    })

                                    if p_rem_hp <= 0:
                                        combat_steps.append({"idx": 0, "when": 6})
                                        p_idx += 1
                                        if p_idx < len(p_fighters_sim):
                                            p_rem_hp = p_fighters_sim[p_idx]["hp"]

                                # Guarantee decisive conclusion if turn cap reached
                                if e_idx < len(e_fighters_sim) and p_idx < len(p_fighters_sim):
                                    while e_idx < len(e_fighters_sim):
                                        combat_steps.append({
                                            "idx": 0,
                                            "when": 2,
                                            "sid": int(p_fighters_sim[p_idx]["atkSkills"][0]),
                                            "ahp": 0,
                                            "bhp": -int(max(1, e_rem_hp)),
                                            "status": 3
                                        })
                                        combat_steps.append({"idx": 1, "when": 6})
                                        e_idx += 1
                                        if e_idx < len(e_fighters_sim):
                                            e_rem_hp = e_fighters_sim[e_idx]["hp"]

                                pve_win = 1 if e_idx >= len(e_fighters_sim) else 0
                                # CRITICAL end-of-combat sentinel (`ArmatureType.GAME_OVER = -1`)
                                combat_steps.append({"idx": -1, "when": -1})

                            adv_list, eadv_list = load_or_init_adv_progress(c_adv, u_row)
                            target_arr = eadv_list if adv_type == 2 else adv_list

                            hero_lvup_map = {}
                            hero_rxp_map = {}

                            if pve_win == 1:
                                # Save stage completion inside unlocked chapter (for tutorial pass 1-1..1-3, ensure Chapter 1 exists)
                                if ch == 1 and len(target_arr) == 0:
                                    target_arr.append([])
                                if 1 <= ch <= len(target_arr):
                                    ch_stages = set(target_arr[ch - 1])
                                    ch_stages.add(int(st))
                                    target_arr[ch - 1] = sorted(ch_stages)

                                    main_req = CHAPTER_MAIN_STAGES.get(ch, list(range(1, 7)))
                                    all_main_done = all(ms in ch_stages for ms in main_req)

                                    if adv_type == 1:
                                        # Unlock next Normal chapter ONLY when ALL main-thread stages of chapter `ch` are cleared!
                                        if all_main_done and len(adv_list) == ch and ch < 15:
                                            adv_list.append([])
                                        # Unlock Hard mode for chapter `ch` once Normal chapter `ch` main stages are cleared
                                        if all_main_done and len(eadv_list) < ch:
                                            while len(eadv_list) < ch:
                                                eadv_list.append([])
                                    else:
                                        if all_main_done and len(eadv_list) == ch and ch < len(adv_list) and ch < 15:
                                            eadv_list.append([])

                                new_ch = max(1, len(adv_list))
                                cur_ch_done = adv_list[new_ch - 1] if new_ch - 1 < len(adv_list) else []
                                cur_main_req = CHAPTER_MAIN_STAGES.get(new_ch, list(range(1, 7)))
                                new_st = max(cur_main_req) + 1
                                for ms in cur_main_req:
                                    if ms not in cur_ch_done:
                                        new_st = ms
                                        break

                                cur_exp = int(u_row.get("exp") or 0) + exp_gain
                                cur_silver = int(u_row.get("silver") or 0) + silver_gain
                                cur_stamina = max(0, int(u_row.get("stamina") or 100) - energy_cost)
                                cur_level = max(1, int(u_row.get("level") or 1))

                                c_adv.execute("SELECT level FROM master_levels WHERE player_exp <= %s ORDER BY level DESC LIMIT 1", (cur_exp,))
                                lv_row = c_adv.fetchone()
                                if lv_row:
                                    cur_level = max(cur_level, int(lv_row["level"]))
                                # Tutorial stages 1-1..1-3 guarantee player reaches at least stage+1 level for tutorial result panel
                                if is_tutorial_pass and ch == 1 and st in (1, 2, 3):
                                    cur_level = max(cur_level, st + 1)

                                c_adv.execute("""
                                    UPDATE users
                                    SET map_chapter = %s, map_stage = %s, adv_progress = %s, exp = %s, silver = %s, stamina = %s, level = %s
                                    WHERE id = %s
                                """, (new_ch, new_st, json.dumps({"adv": adv_list, "eadv": eadv_list}), cur_exp, cur_silver, cur_stamina, cur_level, cur_uid))

                                # Grant rxp_gain to deployed combat ninjas (is_main IN (1, 2, 3)) and track level-ups
                                c_adv.execute("SELECT id, level, exp FROM player_ninjas WHERE user_id = %s AND is_main IN (1, 2, 3) ORDER BY is_main ASC", (cur_uid,))
                                team_rows = c_adv.fetchall()
                                if not team_rows:
                                    c_adv.execute("SELECT id, level, exp FROM player_ninjas WHERE user_id = %s ORDER BY id ASC LIMIT 1", (cur_uid,))
                                    team_rows = c_adv.fetchall()

                                for tr in team_rows:
                                    thid = int(tr["id"])
                                    old_hlv = max(1, int(tr.get("level") or 1))
                                    h_exp = int(tr.get("exp") or 0) + rxp_gain
                                    new_hlv = old_hlv
                                    u_lv_cap = min(150, cur_level)
                                    while new_hlv < u_lv_cap and h_exp >= get_level_rxp_req(new_hlv):
                                        h_exp -= get_level_rxp_req(new_hlv)
                                        new_hlv += 1
                                    if new_hlv >= 150:
                                        h_exp = 0
                                    elif new_hlv >= u_lv_cap:
                                        h_exp = min(h_exp, max(0, get_level_rxp_req(new_hlv) - 1))
                                    if is_tutorial_pass and ch == 1 and new_hlv < st:
                                        new_hlv = st
                                    hero_lvup_map[str(thid)] = (new_hlv > old_hlv)
                                    hero_rxp_map[str(thid)] = rxp_gain
                                    c_adv.execute("UPDATE player_ninjas SET level = %s, exp = %s WHERE id = %s", (new_hlv, h_exp, thid))

                                conn_adv.commit()
                                print(f"[+] Stage {ch}-{st} (type={adv_type}, key={pve_key}, win=1) saved! adv[{ch-1}]={target_arr[ch-1] if ch-1 < len(target_arr) else []}", flush=True)
                            else:
                                print(f"[*] Stage {ch}-{st} (type={adv_type}, key={pve_key}, win=0) player defeated — progress unchanged", flush=True)

                            up_data = get_player_full_data(cur_uid)

                            await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))

                            if is_tutorial_pass:
                                # CRITICAL: Stages 1-1..1-3 run local `combatTiro` in GameLayerScene!
                                # NEVER send `"fightRes"` here or it overwrites TiroData's local combat script!
                                reply = {
                                    "type": 29,
                                    "source": {
                                        "heros": up_data["heros"],
                                        "adventure": up_data["adventure"],
                                        "player": up_data["player"],
                                        "energyRegen": up_data["energyRegen"]
                                    },
                                    "timeStamp": now_ms()
                                }
                                await websocket.send(json.dumps(reply))
                            elif is_sweep:
                                # Sweep (`sweep >= 1`) opens adventureStageOut via operResult.type == 7 without entering combat
                                sweep_rows = [
                                    {
                                        "silver": unit_silver,
                                        "exp": unit_exp,
                                        "rxp": unit_rxp,
                                        "items": {}
                                    }
                                    for _ in range(sweep_count)
                                ]
                                reply = {
                                    "type": 29,
                                    "source": {
                                        "heros": up_data["heros"],
                                        "adventure": up_data["adventure"],
                                        "player": up_data["player"],
                                        "energyRegen": up_data["energyRegen"],
                                        "operResult": {
                                            "type": 7,
                                            "res": 0,
                                            "success": True,
                                            "heroRxp": hero_rxp_map,
                                            "param": sweep_rows
                                        }
                                    },
                                    "timeStamp": now_ms()
                                }
                                await websocket.send(json.dumps(reply))
                            else:
                                # Normal PVE battle (Stage 1-4 onwards, Chapters 1..15):
                                # Populate post-battle lv/exp/lvUp on `player_roles` for GameOverScene / WinScene
                                h_map_post = up_data["heros"].get("heros", {})
                                for pf in p_fighters_sim:
                                    pf_hid = str(pf["hid"])
                                    post_h = h_map_post.get(pf_hid, pf)
                                    player_roles.append({
                                        "id": int(pf["id"]),
                                        "hp": int(pf["hp"]),
                                        "skillList": pf["skillList"],
                                        "lv": int(post_h.get("lv") or pf["lv"]),
                                        "exp": int(post_h.get("exp") or 0),
                                        "lvUp": bool(hero_lvup_map.get(pf_hid, False))
                                    })

                                # CRITICAL: GameConnection.handleGameCommand maps `"fightRes"` -> `GameData.getInstance().setData(...)`!
                                # (`"combat"` maps to `CombatData`, NOT `GameData`!)
                                combat_payload = {
                                    "win": pve_win,
                                    "pass": pve_win,
                                    "fighters": [
                                        {"roleList": player_roles},
                                        {"roleList": enemy_roles}
                                    ],
                                    "combat": combat_steps,
                                    "reward": {
                                        "silver": silver_gain if pve_win else 0,
                                        "exp": exp_gain if pve_win else 0,
                                        "rxp": rxp_gain if pve_win else 0
                                    }
                                }

                                reply = {
                                    "type": 29,
                                    "source": {
                                        "fightRes": combat_payload,
                                        "heros": up_data["heros"],
                                        "adventure": up_data["adventure"],
                                        "player": up_data["player"],
                                        "energyRegen": up_data["energyRegen"]
                                    },
                                    "timeStamp": now_ms()
                                }
                                await websocket.send(json.dumps(reply))
                    finally:
                        conn_adv.close()

                elif isinstance(source, dict) and "produceBuild" in source:
                    # Client building silver harvest / produce
                    build_val = source.get("produceBuild")
                    b_id = build_val.get("id", 2) if isinstance(build_val, dict) else int(build_val or 2)
                    print(f"[*] Received produceBuild for building {b_id} from client", flush=True)

                    now_sec = int(time.time())
                    is_on_cd = False
                    remaining_cd = 0
                    b_lv = 10
                    reward_silver = 2000
                    cd_sec = 3600
                    new_silver = 50000

                    conn_pb = get_db()
                    try:
                        with conn_pb.cursor() as c_pb:
                            # 1. Resolve user ID
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_pb.execute("SELECT id, silver FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_pb.execute("SELECT id, silver FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_pb = c_pb.fetchone()
                            if u_pb:
                                cur_uid = u_pb["id"]
                                cur_silver = int(u_pb.get("silver") or 0)
                            else:
                                cur_silver = 50000

                            # 2. Get master building info
                            c_pb.execute("SELECT id, produce, cd FROM master_buildings WHERE id = %s", (b_id,))
                            mb_info = c_pb.fetchone()
                            if mb_info and mb_info.get("produce"):
                                m = re.search(r"silver\|(\d+)", mb_info["produce"])
                                if m:
                                    reward_silver = int(m.group(1))
                            elif b_id in (5, 6):
                                reward_silver = 4000
                            elif b_id in (9, 12, 17):
                                reward_silver = 8000
                            elif b_id in (7, 10, 14, 15, 16):
                                reward_silver = 15000

                            if mb_info and mb_info.get("cd"):
                                try:
                                    cd_sec = int(mb_info["cd"].split("|")[0]) * 60
                                except Exception:
                                    cd_sec = 3600
                            elif b_id in (5, 6):
                                cd_sec = 7200
                            elif b_id in (9, 12, 17):
                                cd_sec = 14400
                            elif b_id in (7, 10, 14, 15, 16):
                                cd_sec = 28800

                            # Apply building level silver bonus (+10% per level above 1, matching Building.js upValue="10")
                            b_lv_chk = 10
                            c_pb.execute("SELECT level, last_produce_time FROM player_buildings WHERE user_id = %s AND building_id = %s", (cur_uid, b_id))
                            pb_data = c_pb.fetchone()
                            last_time = pb_data.get("last_produce_time", 0) if pb_data else 0
                            b_lv = pb_data.get("level", 10) if pb_data else 10
                            b_lv_chk = max(1, int(b_lv or 1))
                            reward_silver = int(round(reward_silver * (1.0 + max(0, b_lv_chk - 1) * 0.1)))
                            elapsed = now_sec - last_time

                            if last_time > 0 and cd_sec > 0 and elapsed < cd_sec:
                                is_on_cd = True
                                remaining_cd = cd_sec - elapsed
                                new_silver = cur_silver
                            else:
                                # Cooldown passed: grant reward and save new timestamp
                                new_silver = cur_silver + reward_silver
                                c_pb.execute("UPDATE users SET silver = %s WHERE id = %s", (new_silver, cur_uid))
                                c_pb.execute("""
                                    INSERT INTO player_buildings (user_id, building_id, level, last_produce_time)
                                    VALUES (%s, %s, %s, %s)
                                    ON DUPLICATE KEY UPDATE last_produce_time = VALUES(last_produce_time)
                                """, (cur_uid, b_id, b_lv, now_sec))
                    finally:
                        conn_pb.close()

                    # 1. Dismiss network loading spinner
                    await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))

                    if is_on_cd:
                        print(f"[!] Building {b_id} harvest rejected: on cooldown ({remaining_cd}s remaining)", flush=True)
                        up_data = get_player_full_data(cur_uid)
                        reply = {
                            "type": 29,
                            "source": {
                                "buildings": {
                                    "build": up_data["buildings"]["build"]
                                }
                            },
                            "timeStamp": now_ms()
                        }
                        await websocket.send(json.dumps(reply))
                    else:
                        print(f"[+] Building {b_id} harvest success: +{reward_silver} silver (total: {new_silver}), cd started: {cd_sec}s", flush=True)
                        up_data = get_player_full_data(cur_uid)
                        # 2. Send operResult type 9 + homeCoinReward (for backend-adapter toast) + player + buildings
                        reply = {
                            "type": 29,
                            "source": {
                                "operResult": {
                                    "type": 9,
                                    "res": 0,
                                    "param": {
                                        "silver": reward_silver
                                    }
                                },
                                "homeCoinReward": {
                                    "id": f"{b_id}:{now_sec}",
                                    "silver": reward_silver
                                },
                                "player": up_data["player"],
                                "buildings": {
                                    "build": up_data["buildings"]["build"]
                                }
                            },
                            "timeStamp": now_ms()
                        }
                        await websocket.send(json.dumps(reply))

                elif isinstance(source, dict) and "redeemCode" in source:
                    rc_payload = source.get("redeemCode")
                    code_str = ""
                    if isinstance(rc_payload, dict):
                        code_str = str(rc_payload.get("code") or rc_payload.get("card") or "").strip().upper()
                    else:
                        code_str = str(rc_payload or "").strip().upper()
                    print(f"[*] Received redeemCode '{code_str}' from {current_user}", flush=True)

                    res_code = 1
                    res_msg = "Kode redeem tidak valid atau sudah kadaluarsa."
                    up_data = None

                    if code_str:
                        conn_rc = get_db()
                        try:
                            with conn_rc.cursor() as c_rc:
                                cur_uid = 1
                                if str(current_user).isdigit():
                                    c_rc.execute("SELECT id, gold, silver FROM users WHERE id = %s", (int(current_user),))
                                else:
                                    c_rc.execute("SELECT id, gold, silver FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                                u_rc = c_rc.fetchone()
                                if u_rc:
                                    cur_uid = int(u_rc["id"])
                                    c_rc.execute("SELECT * FROM redeem_codes WHERE UPPER(code) = %s AND is_active = 1 LIMIT 1", (code_str,))
                                    rc_row = c_rc.fetchone()
                                    if rc_row:
                                        c_rc.execute("SELECT id FROM redeem_claims WHERE user_id = %s AND UPPER(code) = %s LIMIT 1", (cur_uid, code_str))
                                        if c_rc.fetchone():
                                            res_code = 1
                                            res_msg = "Kode redeem ini sudah pernah Anda klaim."
                                        else:
                                            rg = int(rc_row.get("reward_gold") or 0)
                                            rs = int(rc_row.get("reward_silver") or 0)
                                            c_rc.execute("INSERT INTO redeem_claims (user_id, code) VALUES (%s, %s)", (cur_uid, code_str))
                                            c_rc.execute("UPDATE users SET gold = gold + %s, silver = silver + %s WHERE id = %s", (rg, rs, cur_uid))
                                            conn_rc.commit()
                                            res_code = 0
                                            res_msg = f"Berhasil klaim kode {code_str}! (+{rg} Gold, +{rs} Silver)"
                                            up_data = get_player_full_data(cur_uid)
                        except Exception as eRc:
                            print(f"[!] redeemCode error: {eRc}", flush=True)
                        finally:
                            conn_rc.close()

                    await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                    reply_src = {
                        "redeemResult": {"res": res_code, "msg": res_msg}
                    }
                    if up_data:
                        reply_src["player"] = up_data["player"]
                    await websocket.send(json.dumps({
                        "type": 29,
                        "source": reply_src,
                        "timeStamp": now_ms()
                    }))

                elif isinstance(source, dict) and "openBuild" in source:
                    # Client opened a Village Building (`LaMianGuanScene` id=3, `NinJaRoomScene` id=1, etc.)
                    # MUST return `"buildings"` so `onChangeBuildData` fires `createMenu()` (enabling `X` close button)
                    # and starts `schedule(this.onFrame)` (spawning Ramen ninja customers)!
                    ob_val = source.get("openBuild")
                    ob_id = ob_val.get("id", 3) if isinstance(ob_val, dict) else int(ob_val or 3)
                    print(f"[*] Received openBuild for building {ob_id} from {current_user}", flush=True)

                    conn_ob = get_db()
                    try:
                        with conn_ob.cursor() as c_ob:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_ob.execute("SELECT id FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_ob.execute("SELECT id FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_ob = c_ob.fetchone()
                            if u_ob:
                                cur_uid = int(u_ob["id"])
                        up_data = get_player_full_data(cur_uid)
                    finally:
                        conn_ob.close()

                    await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                    ob_src = {
                        "buildings": up_data["buildings"],
                        "player": up_data["player"],
                        "energyRegen": up_data["energyRegen"],
                        "laboratoryRules": up_data["laboratoryRules"],
                        "activities": up_data["activities"],
                        "activityRules": up_data["activityRules"]
                    }
                    if int(ob_id) == 6:
                        ob_src["pracInfo"] = up_data["pracInfo"]
                        ob_src["practiceRules"] = up_data["practiceRules"]
                        ob_src["guys"] = up_data["guys"]
                    elif int(ob_id) == 12:
                        ob_src["recInfo"] = up_data["recInfo"]
                    elif int(ob_id) == 15:
                        ob_src["newRecInfo"] = up_data["newRecInfo"]
                    await websocket.send(json.dumps({
                        "type": 29,
                        "source": ob_src,
                        "timeStamp": now_ms()
                    }))

                elif isinstance(source, dict) and "takeForce" in source:
                    # Ramen Restaurant (`LaMianGuanScene`, Building 3): rob silver from ninja customer after eating ramen
                    print(f"[*] Received takeForce (Ramen silver claim) from {current_user}", flush=True)
                    today_str = today_wib_str()
                    conn_tf = get_db()
                    try:
                        with conn_tf.cursor() as c_tf:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_tf.execute("SELECT * FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_tf.execute("SELECT * FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_tf = c_tf.fetchone() or {}
                            if u_tf:
                                cur_uid = int(u_tf["id"])

                            vip_lv = max(0, min(12, int(u_tf.get("vip_level") or 0)))
                            max_rob = VIP_RAMEN_LIMIT.get(vip_lv, 3)

                            c_tf.execute("SELECT * FROM player_buildings WHERE user_id = %s AND building_id = 3", (cur_uid,))
                            pb3 = c_tf.fetchone()
                            b_lv = int((pb3 or {}).get("level") or 10)
                            last_time = int((pb3 or {}).get("last_produce_time") or 0)
                            if pb3 and (pb3.get("last_free_date") or "") == today_str:
                                rem_rob = int(pb3.get("free_draws") if pb3.get("free_draws") is not None else max_rob)
                            else:
                                rem_rob = max_rob

                            if rem_rob <= 0:
                                up_data = get_player_full_data(cur_uid)
                                await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                                await websocket.send(json.dumps({
                                    "type": 29,
                                    "source": {
                                        "buildings": up_data["buildings"],
                                        "player": up_data["player"],
                                        "operResult": {
                                            "type": 20,
                                            "res": 3044
                                        }
                                    },
                                    "timeStamp": now_ms()
                                }))
                            else:
                                rem_rob -= 1
                                # Authentic Ramen robbery silver (`2000` base + 10% per building level)
                                silver_rob = 2000 + max(0, b_lv - 1) * 200
                                new_silv = int(u_tf.get("silver") or 0) + silver_rob
                                c_tf.execute("UPDATE users SET silver = %s WHERE id = %s", (new_silv, cur_uid))
                                c_tf.execute("""
                                    INSERT INTO player_buildings (user_id, building_id, level, last_produce_time, free_draws, last_free_date)
                                    VALUES (%s, 3, %s, %s, %s, %s)
                                    ON DUPLICATE KEY UPDATE free_draws = %s, last_free_date = %s
                                """, (cur_uid, b_lv, last_time, rem_rob, today_str, rem_rob, today_str))
                                conn_tf.commit()
                                print(f"[+] Ramen takeForce success for uid={cur_uid}: +{silver_rob} silver (rem={rem_rob}/{max_rob})", flush=True)

                                up_data = get_player_full_data(cur_uid)
                                await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                                await websocket.send(json.dumps({
                                    "type": 29,
                                    "source": {
                                        "buildings": up_data["buildings"],
                                        "player": up_data["player"],
                                        "operResult": {
                                            "type": 20,
                                            "res": 0,
                                            "param": silver_rob
                                        }
                                    },
                                    "timeStamp": now_ms()
                                }))
                    finally:
                        conn_tf.close()

                elif isinstance(source, dict) and "giveEnergy" in source:
                    # Ramen Restaurant (`LaMianGuanScene`): Acquire +50 Stamina at 12:00-14:00 & 18:00-20:00 (GMT+7)
                    print(f"[*] Received giveEnergy (Ramen +50 Stamina) from {current_user}", flush=True)
                    cur_slot = get_ramen_stamina_slot()
                    conn_ge = get_db()
                    try:
                        with conn_ge.cursor() as c_ge:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_ge.execute("SELECT * FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_ge.execute("SELECT * FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_ge = c_ge.fetchone() or {}
                            if u_ge:
                                cur_uid = int(u_ge["id"])

                            claimed_slot = str(u_ge.get("ramen_claim_slot") or "")
                            if not cur_slot or claimed_slot == cur_slot:
                                up_data = get_player_full_data(cur_uid)
                                await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                                await websocket.send(json.dumps({
                                    "type": 29,
                                    "source": {
                                        "player": up_data["player"],
                                        "energyRegen": up_data["energyRegen"],
                                        "operResult": {
                                            "type": 9,
                                            "res": 3041
                                        }
                                    },
                                    "timeStamp": now_ms()
                                }))
                            else:
                                bonus_energy = 50
                                new_energy = int(u_ge.get("stamina") if u_ge.get("stamina") is not None else 100) + bonus_energy
                                new_stam_t = 0 if new_energy >= 200 else int(u_ge.get("last_stamina_time") or int(time.time()))
                                c_ge.execute(
                                    "UPDATE users SET stamina = %s, last_stamina_time = %s, ramen_claim_slot = %s WHERE id = %s",
                                    (new_energy, new_stam_t, cur_slot, cur_uid)
                                )
                                conn_ge.commit()
                                print(f"[+] Ramen giveEnergy success for uid={cur_uid}: +50 stamina (slot={cur_slot}, total={new_energy})", flush=True)

                                up_data = get_player_full_data(cur_uid)
                                await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                                await websocket.send(json.dumps({
                                    "type": 29,
                                    "source": {
                                        "player": up_data["player"],
                                        "energyRegen": up_data["energyRegen"],
                                        "operResult": {
                                            "type": 9,
                                            "res": 0,
                                            "param": {"energy": bonus_energy}
                                        }
                                    },
                                    "timeStamp": now_ms()
                                }))
                    finally:
                        conn_ge.close()

                elif isinstance(source, dict) and ("practise" in source or "endPractise" in source):
                    # Hot Spring (Building 6, WenQuanScene): Basic (ptype=0, 1000 silver, 4000 base EXP, 8h) & Advance (ptype=1, 50 gold, 20000 base EXP, 8h)
                    is_end = "endPractise" in source
                    print(f"[*] Received {'endPractise' if is_end else 'practise'} from {current_user}: {source}", flush=True)
                    now_sec = int(time.time())
                    conn_hs = get_db()
                    try:
                        with conn_hs.cursor() as c_hs:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_hs.execute("SELECT * FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_hs.execute("SELECT * FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_hs = c_hs.fetchone() or {}
                            if u_hs:
                                cur_uid = int(u_hs["id"])

                            c_hs.execute("SELECT level FROM player_buildings WHERE user_id = %s AND building_id = 6 LIMIT 1", (cur_uid,))
                            pb6 = c_hs.fetchone()
                            b6_lv = max(1, int((pb6 or {}).get("level") or 10))

                            if not is_end:
                                p_req = source.get("practise")
                                ptype = 0
                                hid = 0
                                if isinstance(p_req, dict):
                                    ptype = 1 if int(p_req.get("ptype") or 0) == 1 else 0
                                    hid = int(p_req.get("hid") or p_req.get("key") or 0)
                                elif isinstance(p_req, (int, float)):
                                    ptype = 1 if int(p_req) == 1 else 0

                                if hid <= 0:
                                    c_hs.execute("SELECT id FROM player_ninjas WHERE user_id = %s ORDER BY is_main DESC, id ASC LIMIT 1", (cur_uid,))
                                    fn_row = c_hs.fetchone()
                                    if fn_row:
                                        hid = int(fn_row["id"])

                                # Check if already bathing
                                c_hs.execute("SELECT * FROM player_hot_springs WHERE user_id = %s LIMIT 1", (cur_uid,))
                                active_hs = c_hs.fetchone()
                                oper_res = 0

                                if not active_hs or int(active_hs.get("hid") or 0) <= 0:
                                    c_hs.execute("SELECT id, level FROM player_ninjas WHERE id = %s AND user_id = %s LIMIT 1", (hid, cur_uid))
                                    hero_row = c_hs.fetchone()
                                    user_lv_cap = min(150, max(1, int(u_hs.get("level") or 1)))
                                    if not hero_row:
                                        oper_res = 1001
                                    elif int(hero_row.get("level") or 1) >= user_lv_cap:
                                        oper_res = 3021
                                    elif ptype == 0:
                                        cost_silv = 1000
                                        cur_silv = int(u_hs.get("silver") or 0)
                                        if cur_silv < cost_silv:
                                            oper_res = 1004
                                        else:
                                            base_exp = int(round(4000 * (1.0 + max(0, b6_lv - 1) * 0.05)))
                                            c_hs.execute("UPDATE users SET silver = silver - %s WHERE id = %s", (cost_silv, cur_uid))
                                            c_hs.execute("""
                                                INSERT INTO player_hot_springs (user_id, hid, ptype, start_time, duration, exp_reward)
                                                VALUES (%s, %s, 0, %s, 28800, %s)
                                                ON DUPLICATE KEY UPDATE hid = VALUES(hid), ptype = 0, start_time = VALUES(start_time), duration = 28800, exp_reward = VALUES(exp_reward)
                                            """, (cur_uid, hid, now_sec, base_exp))
                                            conn_hs.commit()
                                            print(f"[+] Hot Spring Basic started for uid={cur_uid}, hid={hid}, exp={base_exp}", flush=True)
                                    else:
                                        cost_gold = 50
                                        cur_gold = int(u_hs.get("gold") or 0)
                                        if cur_gold < cost_gold:
                                            oper_res = 1003
                                        else:
                                            base_exp = int(round(20000 * (1.0 + max(0, b6_lv - 1) * 0.05)))
                                            c_hs.execute("UPDATE users SET gold = gold - %s WHERE id = %s", (cost_gold, cur_uid))
                                            c_hs.execute("""
                                                INSERT INTO player_hot_springs (user_id, hid, ptype, start_time, duration, exp_reward)
                                                VALUES (%s, %s, 1, %s, 28800, %s)
                                                ON DUPLICATE KEY UPDATE hid = VALUES(hid), ptype = 1, start_time = VALUES(start_time), duration = 28800, exp_reward = VALUES(exp_reward)
                                            """, (cur_uid, hid, now_sec, base_exp))
                                            conn_hs.commit()
                                            print(f"[+] Hot Spring Advance started for uid={cur_uid}, hid={hid}, exp={base_exp}", flush=True)

                                up_data = get_player_full_data(cur_uid)
                                reply_src = {
                                    "player": up_data["player"],
                                    "heros": up_data["heros"],
                                    "buildings": up_data["buildings"],
                                    "pracInfo": up_data["pracInfo"],
                                    "practiceRules": up_data["practiceRules"],
                                    "guys": up_data["guys"],
                                    "operResult": {
                                        "type": 8,
                                        "res": oper_res,
                                        "success": (oper_res == 0)
                                    }
                                }
                            else:
                                # endPractise: check if 8-hour duration finished; if finished grant full EXP + realm premium bonus, else 0 EXP
                                c_hs.execute("SELECT * FROM player_hot_springs WHERE user_id = %s LIMIT 1", (cur_uid,))
                                active_hs = c_hs.fetchone()
                                granted_exp = 0
                                is_completed = False
                                if active_hs and int(active_hs.get("hid") or 0) > 0:
                                    hid = int(active_hs["hid"])
                                    ptype = int(active_hs.get("ptype") or 0)
                                    start_t = int(active_hs.get("start_time") or 0)
                                    dur = max(1, int(active_hs.get("duration") or 28800))
                                    elapsed = max(0, now_sec - start_t)
                                    if elapsed >= dur:
                                        is_completed = True
                                        granted_exp = max(100, int(active_hs.get("exp_reward") or (20000 if ptype == 1 else 4000)))
                                        if ptype == 1:
                                            granted_exp = int(round(granted_exp * 1.2))
                                        # Apply EXP & level-up to ninja (capped at min(150, player.lv))
                                        c_hs.execute("SELECT id, level, exp FROM player_ninjas WHERE id = %s AND user_id = %s LIMIT 1", (hid, cur_uid))
                                        pn_hs = c_hs.fetchone()
                                        if pn_hs:
                                            u_lv_cap = min(150, max(1, int(u_hs.get("level") or 1)))
                                            new_hlv = max(1, int(pn_hs.get("level") or 1))
                                            h_exp = int(pn_hs.get("exp") or 0) + granted_exp
                                            while new_hlv < u_lv_cap and h_exp >= get_level_rxp_req(new_hlv):
                                                h_exp -= get_level_rxp_req(new_hlv)
                                                new_hlv += 1
                                            if new_hlv >= 150:
                                                h_exp = 0
                                            elif new_hlv >= u_lv_cap:
                                                h_exp = min(h_exp, max(0, get_level_rxp_req(new_hlv) - 1))
                                            c_hs.execute("UPDATE player_ninjas SET level = %s, exp = %s WHERE id = %s", (new_hlv, h_exp, hid))
                                    c_hs.execute("DELETE FROM player_hot_springs WHERE user_id = %s", (cur_uid,))
                                    conn_hs.commit()
                                    print(f"[+] Hot Spring endPractise for uid={cur_uid}, hid={hid}: completed={is_completed}, exp=+{granted_exp}", flush=True)

                                up_data = get_player_full_data(cur_uid)
                                reply_src = {
                                    "player": up_data["player"],
                                    "heros": up_data["heros"],
                                    "buildings": up_data["buildings"],
                                    "pracInfo": up_data["pracInfo"],
                                    "practiceRules": up_data["practiceRules"],
                                    "guys": up_data["guys"],
                                    "operResult": {
                                        "type": 9,
                                        "res": 0,
                                        "success": True,
                                        "param": {
                                            "exp": int(granted_exp),
                                            "completed": bool(is_completed)
                                        }
                                    }
                                }
                    finally:
                        conn_hs.close()

                    await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                    await websocket.send(json.dumps({
                        "type": 29,
                        "source": reply_src,
                        "timeStamp": now_ms()
                    }))

                elif isinstance(source, dict) and any(k in source for k in ("recFight", "newRecFight", "refreshTeam", "newRefreshTeam", "recruit", "newRecruit")):
                    # Shadow Ninja Hall (Building 12 `RenYingTangScene`) & Kage Ninja Hall (Building 15 `RenYingTangNewScene`)
                    cmd_key = next(k for k in ("recFight", "newRecFight", "refreshTeam", "newRefreshTeam", "recruit", "newRecruit") if k in source)
                    is_new_hall = cmd_key in ("newRecFight", "newRefreshTeam", "newRecruit")
                    h_type = 2 if is_new_hall else 1
                    b_hall_id = 15 if is_new_hall else 12
                    info_key = "newRecInfo" if is_new_hall else "recInfo"
                    print(f"[*] Received {cmd_key} (Hall type={h_type}) from {current_user}", flush=True)

                    today_str = today_wib_str()
                    reply_src = {}
                    conn_rh = get_db()
                    try:
                        with conn_rh.cursor() as c_rh:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_rh.execute("SELECT * FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_rh.execute("SELECT * FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_rh = c_rh.fetchone() or {}
                            if u_rh:
                                cur_uid = int(u_rh["id"])

                            rec_info_cur, new_rec_info_cur = get_or_init_recruit_hall_state(c_rh, cur_uid)
                            hall_state = new_rec_info_cur if is_new_hall else rec_info_cur
                            r_list = RECRUIT_LIST_BY_TYPE.get(h_type) or []
                            cur_idx = int(hall_state.get("idx") or 0)
                            cur_prog = int(hall_state.get("progress") or 0)
                            is_done_all = cur_idx >= len(r_list) and len(r_list) > 0
                            eff_idx = min(cur_idx, max(0, len(r_list) - 1)) if r_list else 0
                            entry = r_list[eff_idx] if r_list else {"id": 47 if h_type == 1 else 99, "needLv": 5, "level": 15, "energy": 10, "gold": 35, "reward": "<47|1>", "exp": 5, "rxp": 100, "silver": 500}

                            if cmd_key in ("refreshTeam", "newRefreshTeam"):
                                c_rh.execute("SELECT * FROM player_buildings WHERE user_id = %s AND building_id = %s LIMIT 1", (cur_uid, b_hall_id))
                                pb_h = c_rh.fetchone()
                                b_lv = int((pb_h or {}).get("level") or 10)
                                last_prod = int((pb_h or {}).get("last_produce_time") or 0)
                                if pb_h and (pb_h.get("last_free_date") or "") == today_str:
                                    rem_free = int(pb_h.get("free_draws") if pb_h.get("free_draws") is not None else 10)
                                else:
                                    rem_free = 10

                                refresh_gold_cost = 20 if is_new_hall else 9
                                can_refresh = True
                                if rem_free > 0:
                                    rem_free -= 1
                                    c_rh.execute("""
                                        INSERT INTO player_buildings (user_id, building_id, level, last_produce_time, free_draws, last_free_date)
                                        VALUES (%s, %s, %s, %s, %s, %s)
                                        ON DUPLICATE KEY UPDATE free_draws = %s, last_free_date = %s
                                    """, (cur_uid, b_hall_id, b_lv, last_prod, rem_free, today_str, rem_free, today_str))
                                else:
                                    cur_gold = int(u_rh.get("gold") or 0)
                                    if cur_gold >= refresh_gold_cost:
                                        c_rh.execute("UPDATE users SET gold = gold - %s WHERE id = %s", (refresh_gold_cost, cur_uid))
                                    else:
                                        can_refresh = False

                                if can_refresh:
                                    new_team = _roll_hall_team(h_type, int(entry.get("level") or 20))
                                    c_rh.execute("""
                                        INSERT INTO player_recruit_hall (user_id, hall_type, idx, progress, team_json)
                                        VALUES (%s, %s, %s, %s, %s)
                                        ON DUPLICATE KEY UPDATE team_json = VALUES(team_json)
                                    """, (cur_uid, h_type, cur_idx, cur_prog, json.dumps(new_team)))
                                    conn_rh.commit()

                                up_data = get_player_full_data(cur_uid)
                                reply_src = {
                                    "player": up_data["player"],
                                    "buildings": up_data["buildings"],
                                    info_key: up_data[info_key]
                                }
                                if not can_refresh:
                                    reply_src["operResult"] = {"type": 1, "res": 1003, "success": False}

                            elif cmd_key in ("recFight", "newRecFight"):
                                # Build 3v1 Hall Combat (`[player_leader, helper1, helper2]` vs `[boss_rid]`) and return `"fightRes"`!
                                pre_data = get_player_full_data(cur_uid)
                                h_map_pre = pre_data["heros"].get("heros", {})
                                mars_pre = pre_data["heros"].get("mars", [])
                                lead_hid = 0
                                for m_hid in mars_pre:
                                    if m_hid and str(m_hid) in h_map_pre:
                                        lead_hid = int(m_hid)
                                        break
                                if not lead_hid and h_map_pre:
                                    lead_hid = int(next(iter(h_map_pre.keys())))

                                p_fighters_sim = []
                                if lead_hid and str(lead_hid) in h_map_pre:
                                    lh = h_map_pre[str(lead_hid)]
                                    raw_sk = [int(s) for s in (lh.get("skills") or []) if int(s) > 0][:5]
                                    atk_sk = [s for s in raw_sk if is_offensive_attack_skill(s)]
                                    p_fighters_sim.append({
                                        "hid": lead_hid,
                                        "id": int(lh["id"]),
                                        "hp": max(200, int(lh["hp"])),
                                        "att": max(55, int(lh.get("att") or 90)),
                                        "def": max(25, int(lh.get("def") or 55)),
                                        "skillList": raw_sk or [2000],
                                        "atkSkills": atk_sk or [2000],
                                        "lv": int(lh["lv"]),
                                        "exp": int(lh["exp"]),
                                        "isHelper": False
                                    })
                                else:
                                    p_fighters_sim.append({
                                        "hid": 0,
                                        "id": 17,
                                        "hp": 600,
                                        "att": 110,
                                        "def": 60,
                                        "skillList": [1092],
                                        "atkSkills": [1092],
                                        "lv": max(1, int(u_rh.get("level") or 1)),
                                        "exp": 0,
                                        "isHelper": False
                                    })

                                # Append 2 NPC ally helpers from hall_state["team"]
                                for t_ally in (hall_state.get("team") or [])[:2]:
                                    ally_rid = int(t_ally[0]) if isinstance(t_ally, list) and len(t_ally) > 0 else 28
                                    ally_lv = int(t_ally[2]) if isinstance(t_ally, list) and len(t_ally) > 2 else max(15, int(entry.get("level") or 20))
                                    a_role = ROLE_BY_ID.get(ally_rid) or {}
                                    a_raw_sk = str(a_role.get("skill") or "").split("|")[0].strip()
                                    a_sig = int(a_raw_sk) if (a_raw_sk.isdigit() and is_offensive_attack_skill(int(a_raw_sk))) else 2000
                                    a_sk_list = [a_sig]
                                    p_fighters_sim.append({
                                        "hid": 0,
                                        "id": ally_rid,
                                        "hp": max(260, 150 + ally_lv * 42),
                                        "att": max(45, 35 + ally_lv * 14),
                                        "def": max(20, 18 + ally_lv * 8),
                                        "skillList": a_sk_list,
                                        "atkSkills": a_sk_list,
                                        "lv": ally_lv,
                                        "exp": 0,
                                        "isHelper": True
                                    })

                                boss_rid = int(entry.get("id") or 47)
                                boss_lv = max(1, int(entry.get("level") or 15))
                                b_role = ROLE_BY_ID.get(boss_rid) or {}
                                b_raw_sk = str(b_role.get("skill") or "").split("|")[0].strip()
                                b_sig = int(b_raw_sk) if (b_raw_sk.isdigit() and is_offensive_attack_skill(int(b_raw_sk))) else 2000
                                b_sk_list = [b_sig]
                                boss_hp = max(300, 140 + boss_lv * 40)
                                boss_att = max(25, 20 + boss_lv * 9)
                                boss_def = max(12, 10 + boss_lv * 6)

                                enemy_roles = [{
                                    "id": boss_rid,
                                    "hp": boss_hp,
                                    "skillList": b_sk_list
                                }]
                                e_fighters_sim = [{
                                    "id": boss_rid,
                                    "hp": boss_hp,
                                    "att": boss_att,
                                    "def": boss_def,
                                    "atkSkills": b_sk_list
                                }]

                                combat_steps = []
                                p_idx = 0
                                e_idx = 0
                                p_rem_hp = p_fighters_sim[0]["hp"]
                                e_rem_hp = e_fighters_sim[0]["hp"]
                                turn_count = 0

                                while p_idx < len(p_fighters_sim) and e_idx < len(e_fighters_sim) and turn_count < 60:
                                    p_cur = p_fighters_sim[p_idx]
                                    e_cur = e_fighters_sim[e_idx]

                                    use_p_sid = p_cur["atkSkills"][(turn_count // 2) % len(p_cur["atkSkills"])] if (turn_count % 2 == 0) else 2000
                                    sk_mult = 1.45 if use_p_sid != 2000 else 1.0
                                    raw_p_dmg = int(max(45, (p_cur["att"] * sk_mult) - (e_cur["def"] * 0.3)))
                                    is_crit = (turn_count % 3 == 0)
                                    if is_crit:
                                        raw_p_dmg = int(raw_p_dmg * 1.25)
                                    p_dmg = min(e_rem_hp, max(30, raw_p_dmg))
                                    e_rem_hp -= p_dmg

                                    combat_steps.append({
                                        "idx": 0,
                                        "when": 2,
                                        "sid": int(use_p_sid),
                                        "ahp": 0,
                                        "bhp": -int(p_dmg),
                                        "status": 3 if is_crit else 1
                                    })
                                    turn_count += 1

                                    if e_rem_hp <= 0:
                                        combat_steps.append({"idx": 1, "when": 6})
                                        e_idx += 1
                                        break

                                    use_e_sid = e_cur["atkSkills"][0] if (turn_count % 3 == 1 and e_cur["atkSkills"]) else 2000
                                    e_mult = 1.15 if use_e_sid != 2000 else 1.0
                                    raw_e_dmg = int(max(12, (e_cur["att"] * e_mult) - (p_cur["def"] * 0.45)))
                                    e_dmg = min(p_rem_hp, max(10, raw_e_dmg))
                                    p_rem_hp -= e_dmg

                                    combat_steps.append({
                                        "idx": 1,
                                        "when": 2,
                                        "sid": int(use_e_sid),
                                        "ahp": 0,
                                        "bhp": -int(e_dmg),
                                        "status": 1
                                    })

                                    if p_rem_hp <= 0:
                                        combat_steps.append({"idx": 0, "when": 6})
                                        p_idx += 1
                                        if p_idx < len(p_fighters_sim):
                                            p_rem_hp = p_fighters_sim[p_idx]["hp"]

                                if e_idx < len(e_fighters_sim) and p_idx < len(p_fighters_sim):
                                    combat_steps.append({
                                        "idx": 0,
                                        "when": 2,
                                        "sid": int(p_fighters_sim[p_idx]["atkSkills"][0]),
                                        "ahp": 0,
                                        "bhp": -int(max(1, e_rem_hp)),
                                        "status": 3
                                    })
                                    combat_steps.append({"idx": 1, "when": 6})
                                    e_idx = len(e_fighters_sim)

                                fight_win = 1 if e_idx >= len(e_fighters_sim) else 0
                                combat_steps.append({"idx": -1, "when": -1})

                                exp_gain = int(entry.get("exp") or 5) if fight_win else 0
                                rxp_gain = int(entry.get("rxp") or 100) if fight_win else 0
                                silver_gain = int(entry.get("silver") or 800) if fight_win else 0
                                lead_lvup = False

                                # Deduct challenge cost (10 energy for Building 12, 35 gold for Building 15)
                                if is_new_hall:
                                    g_cost = int(entry.get("gold") or 35)
                                    new_gold = max(0, int(u_rh.get("gold") or 0) - g_cost)
                                    new_stam = int(u_rh.get("stamina") if u_rh.get("stamina") is not None else 100)
                                    new_stam_t = int(u_rh.get("last_stamina_time") or 0)
                                else:
                                    e_cost = int(entry.get("energy") or 10)
                                    old_stam = int(u_rh.get("stamina") if u_rh.get("stamina") is not None else 100)
                                    new_stam = max(0, old_stam - e_cost)
                                    old_stam_t = int(u_rh.get("last_stamina_time") or 0)
                                    new_stam_t = int(time.time()) if (new_stam < 200 and old_stam_t <= 0) else old_stam_t
                                    new_gold = int(u_rh.get("gold") or 0)

                                new_exp = int(u_rh.get("exp") or 0) + exp_gain
                                new_silv = int(u_rh.get("silver") or 0) + silver_gain
                                cur_ulv = max(1, int(u_rh.get("level") or 1))
                                c_rh.execute("SELECT level FROM master_levels WHERE player_exp <= %s ORDER BY level DESC LIMIT 1", (new_exp,))
                                lv_r = c_rh.fetchone()
                                if lv_r:
                                    cur_ulv = max(cur_ulv, int(lv_r["level"]))

                                c_rh.execute("""
                                    UPDATE users SET gold = %s, silver = %s, stamina = %s, last_stamina_time = %s, exp = %s, level = %s
                                    WHERE id = %s
                                """, (new_gold, new_silv, new_stam, new_stam_t, new_exp, cur_ulv, cur_uid))

                                if fight_win and lead_hid > 0:
                                    c_rh.execute("SELECT id, level, exp FROM player_ninjas WHERE id = %s AND user_id = %s LIMIT 1", (lead_hid, cur_uid))
                                    pn_lead = c_rh.fetchone()
                                    if pn_lead:
                                        old_hlv = max(1, int(pn_lead.get("level") or 1))
                                        h_exp = int(pn_lead.get("exp") or 0) + rxp_gain
                                        new_hlv = old_hlv
                                        u_lv_cap = min(150, cur_ulv)
                                        while new_hlv < u_lv_cap and h_exp >= get_level_rxp_req(new_hlv):
                                            h_exp -= get_level_rxp_req(new_hlv)
                                            new_hlv += 1
                                        if new_hlv >= 150:
                                            h_exp = 0
                                        elif new_hlv >= u_lv_cap:
                                            h_exp = min(h_exp, max(0, get_level_rxp_req(new_hlv) - 1))
                                        lead_lvup = (new_hlv > old_hlv)
                                        c_rh.execute("UPDATE player_ninjas SET level = %s, exp = %s WHERE id = %s", (new_hlv, h_exp, lead_hid))

                                if fight_win and not is_done_all:
                                    new_prog = min(100, cur_prog + 25)
                                    next_team = _roll_hall_team(h_type, boss_lv)
                                    c_rh.execute("""
                                        INSERT INTO player_recruit_hall (user_id, hall_type, idx, progress, team_json)
                                        VALUES (%s, %s, %s, %s, %s)
                                        ON DUPLICATE KEY UPDATE progress = VALUES(progress), team_json = VALUES(team_json)
                                    """, (cur_uid, h_type, cur_idx, new_prog, json.dumps(next_team)))

                                conn_rh.commit()
                                up_data = get_player_full_data(cur_uid)
                                h_map_post = up_data["heros"].get("heros", {})

                                player_roles = []
                                for pf in p_fighters_sim:
                                    if not pf.get("isHelper") and pf["hid"] and str(pf["hid"]) in h_map_post:
                                        post_h = h_map_post[str(pf["hid"])]
                                        player_roles.append({
                                            "id": int(pf["id"]),
                                            "hp": int(pf["hp"]),
                                            "skillList": pf["skillList"],
                                            "lv": int(post_h.get("lv") or pf["lv"]),
                                            "exp": int(post_h.get("exp") or 0),
                                            "lvUp": bool(lead_lvup)
                                        })
                                    else:
                                        player_roles.append({
                                            "id": int(pf["id"]),
                                            "hp": int(pf["hp"]),
                                            "skillList": pf["skillList"],
                                            "lv": int(pf["lv"]),
                                            "exp": 0,
                                            "lvUp": False
                                        })

                                combat_payload = {
                                    "win": fight_win,
                                    "pass": fight_win,
                                    "fighters": [
                                        {"roleList": player_roles},
                                        {"roleList": enemy_roles}
                                    ],
                                    "combat": combat_steps,
                                    "reward": {
                                        "silver": silver_gain,
                                        "exp": exp_gain,
                                        "rxp": rxp_gain
                                    }
                                }
                                reply_src = {
                                    "fightRes": combat_payload,
                                    "heros": up_data["heros"],
                                    "player": up_data["player"],
                                    "buildings": up_data["buildings"],
                                    "energyRegen": up_data["energyRegen"],
                                    info_key: up_data[info_key]
                                }
                                print(f"[+] Hall {cmd_key} win={fight_win} for uid={cur_uid}: idx={cur_idx}, progress={up_data[info_key]['progress']}%", flush=True)

                            else:
                                # recruit / newRecruit: claim boss ninja or summon card fragments when progress >= 100
                                oper_res = 0
                                claimed_hero_rid = None
                                frag_param = None
                                changed_slot = None

                                if is_done_all or cur_prog < 100:
                                    oper_res = 1
                                else:
                                    rew_id, rew_cnt = _parse_reward_tag(entry.get("reward"))
                                    if rew_id <= 0:
                                        rew_id = int(entry.get("id") or 47)
                                        rew_cnt = 1

                                    if rew_id < 1000:
                                        # Grant whole Ninja into `player_ninjas`
                                        c_rh.execute("SELECT id, name, special_jutsu_id FROM master_ninjas WHERE id = %s LIMIT 1", (rew_id,))
                                        mn_row = c_rh.fetchone()
                                        nin_s1, sum_s1, biju_s1 = get_role_starter_skills(rew_id, (mn_row or {}).get("special_jutsu_id") or 0)
                                        r_tbl = ROLE_BY_ID.get(rew_id) or {}
                                        n_name = (mn_row or {}).get("name") or r_tbl.get("alt") or f"Ninja #{rew_id}"
                                        # Ensure master_ninjas has this ninja id so JOIN in get_player_full_data succeeds
                                        if not mn_row:
                                            q_val = max(1, min(8, int(r_tbl.get("quality") or 5)))
                                            grade_map = {1: "D", 2: "C", 3: "B", 4: "A", 5: "S", 6: "SS", 7: "SSS", 8: "UR"}
                                            xml_val = str(r_tbl.get("xmlfile") or "")
                                            c_rh.execute("""
                                                INSERT IGNORE INTO master_ninjas (id, name, xmlfile, grade, quality, chakra_type, base_hp, base_atk, base_def, base_speed, special_jutsu_id)
                                                VALUES (%s, %s, %s, %s, %s, 1, 550, 130, 100, 110, %s)
                                            """, (rew_id, n_name, xml_val, grade_map.get(q_val, "S"), q_val, nin_s1))
                                        c_rh.execute("""
                                            INSERT INTO player_ninjas (user_id, ninja_id, level, exp, is_main, deploy_slot, jutsu_slot_1, summon_jutsu_id, biju_jutsu_id, slv, star_pt, qlv)
                                            VALUES (%s, %s, 1, 0, 0, 0, %s, %s, %s, 0, 0, 0)
                                        """, (cur_uid, rew_id, nin_s1, sum_s1, biju_s1))
                                        claimed_hero_rid = int(rew_id)
                                    else:
                                        # Grant fragment / material item into `player_items` (category 3 = Materials/Scrolls)
                                        changed_slot = grant_bag_item(c_rh, cur_uid, rew_id, rew_cnt, category=3)
                                        frag_param = {str(rew_id): int(rew_cnt)}

                                    next_idx = cur_idx + 1
                                    next_eff = min(next_idx, max(0, len(r_list) - 1)) if r_list else 0
                                    next_lv = int(r_list[next_eff].get("level") or 20) if r_list else 20
                                    next_team = _roll_hall_team(h_type, next_lv)
                                    c_rh.execute("""
                                        INSERT INTO player_recruit_hall (user_id, hall_type, idx, progress, team_json)
                                        VALUES (%s, %s, %s, 0, %s)
                                        ON DUPLICATE KEY UPDATE idx = VALUES(idx), progress = 0, team_json = VALUES(team_json)
                                    """, (cur_uid, h_type, next_idx, json.dumps(next_team)))
                                    conn_rh.commit()
                                    print(f"[+] Hall {cmd_key} claimed reward <{rew_id}|{rew_cnt}> for uid={cur_uid}, advanced to idx={next_idx}", flush=True)

                                up_data = get_player_full_data(cur_uid)
                                hall_payload = dict(up_data[info_key])
                                if claimed_hero_rid:
                                    # Triggers native `PromptView.setPageView("gainNinJa", {heti: true, rid})` in `onChangeRecInfoData`!
                                    hall_payload["rid"] = claimed_hero_rid

                                reply_src = {
                                    "player": up_data["player"],
                                    "heros": up_data["heros"],
                                    "buildings": up_data["buildings"],
                                    info_key: hall_payload
                                }
                                if changed_slot:
                                    reply_src["itemList"] = [changed_slot]
                                if is_new_hall:
                                    if oper_res != 0:
                                        reply_src["operResult"] = {"type": 36, "res": oper_res, "success": False}
                                    elif frag_param:
                                        # Triggers `RenYingTangNewScene.onChangeOperResult` (type 36) -> `PropertyTools.gainItem({6199: 50})`!
                                        reply_src["operResult"] = {"type": 36, "res": 0, "success": True, "param": frag_param}
                                    else:
                                        # Clear loading spinner on RenYingTangNewScene when claiming whole hero via newRecInfo.rid
                                        reply_src["operResult"] = {"type": 1, "res": 0, "success": True}
                                else:
                                    if oper_res != 0:
                                        reply_src["operResult"] = {"type": 1, "res": oper_res, "success": False}
                                    else:
                                        reply_src["operResult"] = {"type": 1, "res": 0, "success": True}
                    except Exception as eRh:
                        print(f"[!] Hall {cmd_key} error: {eRh}", flush=True)
                        reply_src = {
                            "recoveryError": {"code": "HALL_ERROR", "message": str(eRh)},
                            "operResult": {"type": 36 if is_new_hall else 1, "res": 1, "success": False}
                        }
                    finally:
                        conn_rh.close()

                    await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                    await websocket.send(json.dumps({
                        "type": 29,
                        "source": reply_src,
                        "timeStamp": now_ms()
                    }))

                elif isinstance(source, dict) and "exchange" in source:
                    # Laboratory (`ShiYanShiScene`, Building 8):
                    # - type 0: Combine (absorb up to 10 reserve ninjas -> grant EXP & Star Points `pt`, advance `slv` 0->1->2->3->4 stars & color)
                    # - type 1: Soul Fusion (absorb up to 10 identical ninjas -> advance `qlv` +1..+30)
                    # - type 2: Skill Transfer (move Ninjutsu slot `srcIdx` from `srcId` to `tarId` slot `tarIdx`)
                    ex_payload = source.get("exchange") or {}
                    ex_type = int(ex_payload.get("type") if ex_payload.get("type") is not None else 0)
                    tar_hid = int(ex_payload.get("tarId") or 0)
                    src_hid = int(ex_payload.get("srcId") or 0)
                    raw_src_list = ex_payload.get("srcList")
                    print(f"[*] Received exchange (type={ex_type}, tarId={tar_hid}, srcId={src_hid}, srcList={raw_src_list}) from {current_user}", flush=True)

                    reply_src = {}
                    conn_ex = get_db()
                    try:
                        with conn_ex.cursor() as c_ex:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_ex.execute("SELECT * FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_ex.execute("SELECT * FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_ex = c_ex.fetchone() or {}
                            if u_ex:
                                cur_uid = int(u_ex["id"])
                            u_lv = max(1, int(u_ex.get("level") or 1))
                            u_gold = int(u_ex.get("gold") or 0)

                            # Check active Hot Spring ninja so bathing ninja cannot be accidentally consumed
                            c_ex.execute("SELECT hid FROM player_hot_springs WHERE user_id = %s LIMIT 1", (cur_uid,))
                            hs_row = c_ex.fetchone()
                            bath_hid = int(hs_row["hid"]) if hs_row and hs_row.get("hid") else 0

                            c_ex.execute("""
                                SELECT pn.*, mn.quality AS base_quality, mn.name AS ninja_name
                                FROM player_ninjas pn
                                LEFT JOIN master_ninjas mn ON mn.id = pn.ninja_id
                                WHERE pn.id = %s AND pn.user_id = %s
                                LIMIT 1
                            """, (tar_hid, cur_uid))
                            tar_row = c_ex.fetchone()

                            if not tar_row:
                                up_data = get_player_full_data(cur_uid)
                                reply_src = {
                                    "player": up_data["player"],
                                    "heros": up_data["heros"],
                                    "laboratoryRules": LABORATORY_RULES,
                                    "recoveryError": {"code": "TARGET_NOT_FOUND", "message": "Target ninja tidak ditemukan."},
                                    "operResult": {"type": 6, "res": 6029, "success": False}
                                }
                            elif ex_type in (0, 1):
                                donor_ids = []
                                if isinstance(raw_src_list, list):
                                    for x in raw_src_list:
                                        try:
                                            xi = int(x)
                                            if xi > 0 and xi != tar_hid and xi not in donor_ids:
                                                donor_ids.append(xi)
                                        except Exception:
                                            pass
                                if not donor_ids and src_hid > 0 and src_hid != tar_hid:
                                    donor_ids.append(src_hid)
                                donor_ids = donor_ids[:10]

                                donor_rows = []
                                if donor_ids:
                                    placeholders = ",".join(["%s"] * len(donor_ids))
                                    c_ex.execute(f"""
                                        SELECT pn.*, mn.quality AS base_quality
                                        FROM player_ninjas pn
                                        LEFT JOIN master_ninjas mn ON mn.id = pn.ninja_id
                                        WHERE pn.user_id = %s AND pn.id IN ({placeholders})
                                    """, tuple([cur_uid] + donor_ids))
                                    fetched_map = {int(r["id"]): r for r in c_ex.fetchall()}
                                    for d_id in donor_ids:
                                        dr = fetched_map.get(d_id)
                                        if not dr:
                                            continue
                                        if int(dr.get("is_main") or 0) > 0 or int(dr.get("deploy_slot") or 0) > 0:
                                            continue
                                        if bath_hid > 0 and d_id == bath_hid:
                                            continue
                                        donor_rows.append(dr)

                                tar_base_q = max(1, min(8, int(tar_row.get("base_quality") or (ROLE_BY_ID.get(int(tar_row["ninja_id"])) or {}).get("quality") or 1)))
                                tar_nid = int(tar_row["ninja_id"])

                                if ex_type == 0:
                                    # Combine: exclude identical ninja_id (identical role belongs to Soul Fusion)
                                    valid_donors = [dr for dr in donor_rows if int(dr["ninja_id"]) != tar_nid]
                                    if not valid_donors:
                                        up_data = get_player_full_data(cur_uid)
                                        reply_src = {
                                            "player": up_data["player"],
                                            "heros": up_data["heros"],
                                            "laboratoryRules": LABORATORY_RULES,
                                            "recoveryError": {"code": "NO_VALID_DONOR", "message": "Pilih ninja bahan cadangan terlebih dahulu."},
                                            "operResult": {"type": 6, "res": 3009, "success": False}
                                        }
                                    else:
                                        gained_exp = 0
                                        gained_pt = 0
                                        deleted_hids = []
                                        for dr in valid_donors:
                                            d_hid = int(dr["id"])
                                            d_lv = max(1, int(dr.get("level") or 1))
                                            d_rxp = max(0, int(dr.get("exp") or 0))
                                            d_slv = max(0, int(dr.get("slv") or 0))
                                            d_qlv = max(0, int(dr.get("qlv") or 0))
                                            d_base_q = max(1, min(8, int(dr.get("base_quality") or (ROLE_BY_ID.get(int(dr["ninja_id"])) or {}).get("quality") or 1)))
                                            gained_exp += calc_hero_whole_exp(d_lv, d_rxp)
                                            gained_pt += calc_hero_whole_star_point(d_base_q, d_slv, d_qlv)
                                            deleted_hids.append(d_hid)

                                        tar_lv = max(1, int(tar_row.get("level") or 1))
                                        tar_rxp = max(0, int(tar_row.get("exp") or 0))
                                        tar_slv = max(0, int(tar_row.get("slv") or 0))
                                        tar_pt = max(0, int(tar_row.get("star_pt") or 0))
                                        was_max_grade = (tar_slv >= get_hero_grade_cap(tar_base_q))
                                        if was_max_grade:
                                            gained_pt = 0

                                        new_lv, new_rxp, new_slv, new_pt = apply_hero_exp_and_star_points(
                                            tar_base_q, tar_lv, tar_rxp, tar_slv, tar_pt, gained_exp, gained_pt, max_lv=min(150, u_lv)
                                        )

                                        del_placeholders = ",".join(["%s"] * len(deleted_hids))
                                        c_ex.execute(f"DELETE FROM player_ninjas WHERE user_id = %s AND id IN ({del_placeholders})", tuple([cur_uid] + deleted_hids))
                                        c_ex.execute("""
                                            UPDATE player_ninjas
                                            SET level = %s, exp = %s, slv = %s, star_pt = %s
                                            WHERE id = %s AND user_id = %s
                                        """, (new_lv, new_rxp, new_slv, new_pt, tar_hid, cur_uid))
                                        conn_ex.commit()
                                        print(f"[+] Combine uid={cur_uid} tar={tar_hid}: -{len(deleted_hids)} donors, +{gained_exp} EXP, +{gained_pt} StarPt | slv {tar_slv}->{new_slv}, pt {tar_pt}->{new_pt}, lv {tar_lv}->{new_lv}", flush=True)

                                        up_data = get_player_full_data(cur_uid)
                                        for d_hid in deleted_hids:
                                            up_data["heros"]["heros"][str(d_hid)] = None
                                        reply_src = {
                                            "player": up_data["player"],
                                            "heros": up_data["heros"],
                                            "laboratoryRules": LABORATORY_RULES,
                                            "operResult": {
                                                "type": 6,
                                                "res": 0,
                                                "success": True,
                                                "param": [gained_exp, gained_pt]
                                            }
                                        }
                                else:
                                    # Soul Fusion (`ex_type == 1`): identical `ninja_id` donors -> increment `qlv`
                                    cur_qlv = max(0, int(tar_row.get("qlv") or 0))
                                    max_qlv = MAX_SOUL_FUSION_BY_QUALITY.get(tar_base_q, 30)
                                    room = max(0, max_qlv - cur_qlv)
                                    valid_donors = [dr for dr in donor_rows if int(dr["ninja_id"]) == tar_nid][:room]
                                    if not valid_donors:
                                        up_data = get_player_full_data(cur_uid)
                                        reply_src = {
                                            "player": up_data["player"],
                                            "heros": up_data["heros"],
                                            "laboratoryRules": LABORATORY_RULES,
                                            "recoveryError": {"code": "NO_FUSION_DONOR", "message": "Pilih ninja identik atau batas Soul Fusion sudah maksimal."},
                                            "operResult": {"type": 6, "res": 3009, "success": False}
                                        }
                                    else:
                                        deleted_hids = [int(dr["id"]) for dr in valid_donors]
                                        new_qlv = min(max_qlv, cur_qlv + len(deleted_hids))
                                        del_placeholders = ",".join(["%s"] * len(deleted_hids))
                                        c_ex.execute(f"DELETE FROM player_ninjas WHERE user_id = %s AND id IN ({del_placeholders})", tuple([cur_uid] + deleted_hids))
                                        c_ex.execute("UPDATE player_ninjas SET qlv = %s WHERE id = %s AND user_id = %s", (new_qlv, tar_hid, cur_uid))
                                        conn_ex.commit()
                                        print(f"[+] Soul Fusion uid={cur_uid} tar={tar_hid}: qlv {cur_qlv}->{new_qlv} (-{len(deleted_hids)} copies)", flush=True)

                                        up_data = get_player_full_data(cur_uid)
                                        for d_hid in deleted_hids:
                                            up_data["heros"]["heros"][str(d_hid)] = None
                                        reply_src = {
                                            "player": up_data["player"],
                                            "heros": up_data["heros"],
                                            "laboratoryRules": LABORATORY_RULES,
                                            "operResult": {
                                                "type": 6,
                                                "res": 0,
                                                "success": True,
                                                "param": [0, 0]
                                            }
                                        }
                            else:
                                # Skill Transfer (`ex_type == 2`)
                                src_idx = max(0, min(4, int(ex_payload.get("srcIdx") if ex_payload.get("srcIdx") is not None else 0)))
                                tar_idx = max(0, min(4, int(ex_payload.get("tarIdx") if ex_payload.get("tarIdx") is not None else 0)))
                                c_ex.execute("SELECT * FROM player_ninjas WHERE id = %s AND user_id = %s LIMIT 1", (src_hid, cur_uid))
                                src_row = c_ex.fetchone()
                                if not src_row or src_hid == tar_hid:
                                    up_data = get_player_full_data(cur_uid)
                                    reply_src = {
                                        "player": up_data["player"],
                                        "heros": up_data["heros"],
                                        "laboratoryRules": LABORATORY_RULES,
                                        "recoveryError": {"code": "INVALID_SKILL_SRC", "message": "Ninja sumber skill tidak valid."},
                                        "operResult": {"type": 6, "res": 3009, "success": False}
                                    }
                                else:
                                    src_col = f"jutsu_slot_{src_idx + 1}"
                                    moved_sid = int(src_row.get(src_col) or 0)
                                    sk_meta = SKILL_BY_ID.get(moved_sid) or {}
                                    sk_q = max(1, min(9, int(sk_meta.get("quality") or 2)))
                                    gold_cost = LAB_SKILL_TRANSFER_GOLD.get(sk_q, 10)
                                    if moved_sid <= 0:
                                        up_data = get_player_full_data(cur_uid)
                                        reply_src = {
                                            "player": up_data["player"],
                                            "heros": up_data["heros"],
                                            "laboratoryRules": LABORATORY_RULES,
                                            "recoveryError": {"code": "EMPTY_SKILL_SLOT", "message": "Pilih skill yang ingin dipindahkan."},
                                            "operResult": {"type": 6, "res": 3009, "success": False}
                                        }
                                    elif u_gold < gold_cost:
                                        up_data = get_player_full_data(cur_uid)
                                        reply_src = {
                                            "player": up_data["player"],
                                            "heros": up_data["heros"],
                                            "laboratoryRules": LABORATORY_RULES,
                                            "recoveryError": {"code": "INSUFFICIENT_GOLD", "message": "Gold tidak mencukupi untuk transfer skill."},
                                            "operResult": {"type": 6, "res": 1007, "success": False}
                                        }
                                    else:
                                        # Choose target slot (prefer requested tar_idx if empty or valid, otherwise first empty slot)
                                        tar_slots = [int(tar_row.get(f"jutsu_slot_{i}") or 0) for i in range(1, 6)]
                                        if tar_slots[tar_idx] == 0:
                                            dest_idx = tar_idx
                                        else:
                                            empty_indices = [idx_s for idx_s, sv in enumerate(tar_slots) if sv == 0]
                                            dest_idx = empty_indices[0] if empty_indices else tar_idx
                                        tar_col = f"jutsu_slot_{dest_idx + 1}"

                                        src_sstar = parse_sstar_dict(src_row.get("jutsu_sstar"))
                                        tar_sstar = parse_sstar_dict(tar_row.get("jutsu_sstar"))
                                        moved_star = int(src_sstar.pop(f"0-{src_idx}", 0) or 0)
                                        if moved_star > 0:
                                            tar_sstar[f"0-{dest_idx}"] = moved_star
                                        else:
                                            tar_sstar.pop(f"0-{dest_idx}", None)

                                        if gold_cost > 0:
                                            c_ex.execute("UPDATE users SET gold = gold - %s WHERE id = %s", (gold_cost, cur_uid))
                                        c_ex.execute(f"UPDATE player_ninjas SET {src_col} = 0, jutsu_sstar = %s WHERE id = %s AND user_id = %s", (json.dumps(src_sstar), src_hid, cur_uid))
                                        c_ex.execute(f"UPDATE player_ninjas SET {tar_col} = %s, jutsu_sstar = %s WHERE id = %s AND user_id = %s", (moved_sid, json.dumps(tar_sstar), tar_hid, cur_uid))
                                        conn_ex.commit()
                                        print(f"[+] Skill Transfer uid={cur_uid}: skill {moved_sid} from hid={src_hid}[{src_idx}] -> hid={tar_hid}[{dest_idx}] (-{gold_cost} gold)", flush=True)

                                        up_data = get_player_full_data(cur_uid)
                                        reply_src = {
                                            "player": up_data["player"],
                                            "heros": up_data["heros"],
                                            "laboratoryRules": LABORATORY_RULES,
                                            "operResult": {
                                                "type": 6,
                                                "res": 0,
                                                "success": True,
                                                "param": moved_sid
                                            }
                                        }
                    except Exception as eEx:
                        print(f"[!] exchange error: {eEx}", flush=True)
                        reply_src = {
                            "recoveryError": {"code": "LAB_ERROR", "message": str(eEx)},
                            "operResult": {"type": 6, "res": 1104, "success": False}
                        }
                    finally:
                        conn_ex.close()

                    await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                    await websocket.send(json.dumps({
                        "type": 29,
                        "source": reply_src,
                        "timeStamp": now_ms()
                    }))

                elif isinstance(source, dict) and "mergeHero" in source:
                    # Ninja Bag -> Merge tab (`ZhuangBeiScene.prototype.mergeHero`): sacrifice 3 ninjas of same quality -> 1 ninja (chance to upgrade +1 quality)
                    mh_payload = source.get("mergeHero") or {}
                    raw_hids = mh_payload.get("hids") or []
                    print(f"[*] Received mergeHero (hids={raw_hids}) from {current_user}", flush=True)

                    reply_src = {}
                    conn_mh = get_db()
                    try:
                        with conn_mh.cursor() as c_mh:
                            cur_uid = 1
                            if str(current_user).isdigit():
                                c_mh.execute("SELECT * FROM users WHERE id = %s", (int(current_user),))
                            else:
                                c_mh.execute("SELECT * FROM users WHERE username = %s OR email = %s", (str(current_user), str(current_user)))
                            u_mh = c_mh.fetchone() or {}
                            if u_mh:
                                cur_uid = int(u_mh["id"])

                            m_hids = []
                            for x in raw_hids:
                                try:
                                    xi = int(x)
                                    if xi > 0 and xi not in m_hids:
                                        m_hids.append(xi)
                                except Exception:
                                    pass

                            if len(m_hids) != 3:
                                up_data = get_player_full_data(cur_uid)
                                reply_src = {
                                    "player": up_data["player"],
                                    "heros": up_data["heros"],
                                    "operResult": {"type": 39, "res": 1104, "success": False}
                                }
                            else:
                                c_mh.execute("""
                                    SELECT pn.*, mn.quality AS base_quality
                                    FROM player_ninjas pn
                                    LEFT JOIN master_ninjas mn ON mn.id = pn.ninja_id
                                    WHERE pn.user_id = %s AND pn.id IN (%s, %s, %s)
                                """, (cur_uid, m_hids[0], m_hids[1], m_hids[2]))
                                m_rows = c_mh.fetchall()
                                if len(m_rows) != 3 or any(int(r.get("is_main") or 0) > 0 or int(r.get("deploy_slot") or 0) > 0 for r in m_rows):
                                    up_data = get_player_full_data(cur_uid)
                                    reply_src = {
                                        "player": up_data["player"],
                                        "heros": up_data["heros"],
                                        "operResult": {"type": 39, "res": 1104, "success": False}
                                    }
                                else:
                                    eff_qs = [
                                        min(8, max(1, int(r.get("base_quality") or 1)) + (max(0, int(r.get("slv") or 0)) // 5))
                                        for r in m_rows
                                    ]
                                    src_q = eff_qs[0]
                                    m_rule = QUALITY_MERGE_RULES.get(src_q)
                                    u_silv = int(u_mh.get("silver") or 0)
                                    u_gold = int(u_mh.get("gold") or 0)
                                    if len(set(eff_qs)) != 1 or not m_rule:
                                        up_data = get_player_full_data(cur_uid)
                                        reply_src = {
                                            "player": up_data["player"],
                                            "heros": up_data["heros"],
                                            "operResult": {"type": 39, "res": 1104, "success": False}
                                        }
                                    elif u_silv < m_rule["silver"] or u_gold < m_rule["gold"]:
                                        up_data = get_player_full_data(cur_uid)
                                        reply_src = {
                                            "player": up_data["player"],
                                            "heros": up_data["heros"],
                                            "operResult": {"type": 39, "res": 1007 if u_gold < m_rule["gold"] else 1006, "success": False}
                                        }
                                    else:
                                        upgraded = (random.randint(1, 100) <= m_rule["rate"])
                                        out_q = min(8, src_q + 1) if upgraded else src_q
                                        c_mh.execute("SELECT * FROM master_ninjas WHERE quality = %s AND gacha_available = 1 ORDER BY RAND() LIMIT 1", (out_q,))
                                        out_master = c_mh.fetchone()
                                        if not out_master:
                                            c_mh.execute("SELECT * FROM master_ninjas WHERE quality = %s ORDER BY RAND() LIMIT 1", (out_q,))
                                            out_master = c_mh.fetchone()
                                        new_rid = int((out_master or {}).get("id") or 17)
                                        nin_s, sum_s, bij_s = get_role_starter_skills(new_rid, int((out_master or {}).get("special_jutsu_id") or 0))

                                        c_mh.execute("UPDATE users SET silver = silver - %s, gold = gold - %s WHERE id = %s", (m_rule["silver"], m_rule["gold"], cur_uid))
                                        c_mh.execute("DELETE FROM player_ninjas WHERE user_id = %s AND id IN (%s, %s, %s)", (cur_uid, m_hids[0], m_hids[1], m_hids[2]))
                                        c_mh.execute("""
                                            INSERT INTO player_ninjas (user_id, ninja_id, level, exp, is_main, deploy_slot, jutsu_slot_1, summon_jutsu_id, biju_jutsu_id, slv, star_pt, qlv)
                                            VALUES (%s, %s, 1, 0, 0, 0, %s, %s, %s, 0, 0, 0)
                                        """, (cur_uid, new_rid, nin_s, sum_s, bij_s))
                                        new_hid = int(c_mh.lastrowid)
                                        conn_mh.commit()
                                        print(f"[+] mergeHero uid={cur_uid}: {m_hids} (q={src_q}) -> rid={new_rid} (q={out_q}, hid={new_hid})", flush=True)

                                        up_data = get_player_full_data(cur_uid)
                                        for d_hid in m_hids:
                                            up_data["heros"]["heros"][str(d_hid)] = None
                                        reply_src = {
                                            "player": up_data["player"],
                                            "heros": up_data["heros"],
                                            "operResult": {
                                                "type": 39,
                                                "res": 0,
                                                "success": True,
                                                "param": {"rid": new_rid, "idx": str(new_hid)}
                                            }
                                        }
                    except Exception as eMh:
                        print(f"[!] mergeHero error: {eMh}", flush=True)
                        reply_src = {"operResult": {"type": 39, "res": 1104, "success": False}}
                    finally:
                        conn_mh.close()

                    await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                    await websocket.send(json.dumps({
                        "type": 29,
                        "source": reply_src,
                        "timeStamp": now_ms()
                    }))

                else:
                    # Echo / Generic command ACK
                    print(f"[*] Handled generic command from client: {list(source.keys()) if isinstance(source, dict) else source}", flush=True)
                    # Dismiss loading spinner
                    await websocket.send(json.dumps({"type": 11, "source": 0, "timeStamp": now_ms()}))
                    reply_src = {
                        "operResult": {"res": 0, "success": True, "type": 1}
                    }
                    if isinstance(source, dict):
                        if "getRingGear" in source:
                            reply_src["ringGear"] = {"bag": [], "stones": 0}
                        if "requestCostumes" in source:
                            reply_src["costumes"] = {"owned": [], "equipped": {}}
                    reply = {
                        "type": 29,
                        "source": reply_src,
                        "timeStamp": now_ms()
                    }
                    await websocket.send(json.dumps(reply))

    except websockets.exceptions.ConnectionClosed as e:
        print(f"[-] Client {client_ip} disconnected: {e}", flush=True)
    except Exception as e:
        print(f"[!] Handler error: {e}", flush=True)

async def network_ip_monitor():
    try:
        sync_file = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'sync_network.py')
        if os.path.exists(sync_file):
            import importlib.util
            spec = importlib.util.spec_from_file_location("sync_network", sync_file)
            if spec and spec.loader:
                sn_mod = importlib.util.module_from_spec(spec)
                spec.loader.exec_module(sn_mod)
                get_current_local_ip = getattr(sn_mod, 'get_current_local_ip', None)
                get_last_synced_ip = getattr(sn_mod, 'get_last_synced_ip', None)
                sync_network_fn = getattr(sn_mod, 'sync_network', None)
                while True:
                    await asyncio.sleep(15)
                    if get_current_local_ip and get_last_synced_ip and sync_network_fn:
                        curr = get_current_local_ip()
                        last = get_last_synced_ip()
                        if curr and last and curr != last:
                            print(f"\n[NETWORK CHANGE DETECTED] IP changed from {last} -> {curr}!", flush=True)
                            print("[*] Running background network auto-synchronizer...", flush=True)
                            try:
                                await asyncio.to_thread(sync_network_fn, True)
                                print(f"[+] Successfully adapted to new IP: {curr}\n", flush=True)
                            except Exception as ex:
                                print(f"[!] Auto-sync error: {ex}", flush=True)
    except Exception:
        pass

async def main():
    print(f"===========================================================", flush=True)
    print(f" [*] Ninja Heroes Local Game WebSocket Server Starting...  ", flush=True)
    print(f" Database: {DB_NAME} on {DB_HOST}:{DB_PORT}                 ", flush=True)
    print(f"===========================================================", flush=True)

    # Start live network IP monitor in background
    asyncio.create_task(network_ip_monitor())

    try:
        conn = get_db()
        with conn.cursor() as cur:
            # Safely check and add required runtime columns if not present
            try:
                cur.execute("""
                    CREATE TABLE IF NOT EXISTS player_hot_springs (
                        user_id INT PRIMARY KEY,
                        hid INT NOT NULL DEFAULT 0,
                        ptype TINYINT NOT NULL DEFAULT 0,
                        start_time INT NOT NULL DEFAULT 0,
                        duration INT NOT NULL DEFAULT 28800,
                        exp_reward INT NOT NULL DEFAULT 4000
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                """)
                cur.execute("""
                    CREATE TABLE IF NOT EXISTS player_recruit_hall (
                        user_id INT NOT NULL,
                        hall_type TINYINT NOT NULL,
                        idx INT NOT NULL DEFAULT 0,
                        progress INT NOT NULL DEFAULT 0,
                        team_json TEXT NULL,
                        PRIMARY KEY (user_id, hall_type)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                """)
                cur.execute("""
                    CREATE TABLE IF NOT EXISTS player_items (
                        user_id INT NOT NULL,
                        category TINYINT NOT NULL DEFAULT 3,
                        slot_idx INT NOT NULL DEFAULT 0,
                        item_id INT NOT NULL,
                        count INT NOT NULL DEFAULT 1,
                        PRIMARY KEY (user_id, category, slot_idx),
                        KEY idx_user_item (user_id, item_id)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                """)
                conn.commit()
            except Exception as eTblCreate:
                print(f"[i] Note on runtime tables check: {eTblCreate}", flush=True)

            try:
                cur.execute("SHOW COLUMNS FROM users LIKE 'remember_token'")
                if not cur.fetchone():
                    cur.execute("ALTER TABLE users ADD COLUMN remember_token VARCHAR(255) NULL")
                    conn.commit()
                    print("[+] Added remember_token column to users table.", flush=True)
            except Exception as eCol:
                print(f"[i] Note on remember_token column check: {eCol}", flush=True)

            try:
                cur.execute("SHOW COLUMNS FROM users LIKE 'last_stamina_time'")
                if not cur.fetchone():
                    cur.execute("ALTER TABLE users ADD COLUMN last_stamina_time INT DEFAULT 0")
                    conn.commit()
                    print("[+] Added last_stamina_time column to users table.", flush=True)
            except Exception as eStam:
                print(f"[i] Note on last_stamina_time column check: {eStam}", flush=True)

            try:
                cur.execute("SHOW COLUMNS FROM player_buildings LIKE 'last_basic_time'")
                if not cur.fetchone():
                    cur.execute("ALTER TABLE player_buildings ADD COLUMN last_basic_time INT DEFAULT 0")
                    conn.commit()
                    print("[+] Added last_basic_time column to player_buildings table.", flush=True)

                cur.execute("SHOW COLUMNS FROM player_buildings LIKE 'last_adv_time'")
                if not cur.fetchone():
                    cur.execute("ALTER TABLE player_buildings ADD COLUMN last_adv_time INT DEFAULT 0")
                    # Migrate previous overloaded last_produce_time on Building 1 (Ninja Hut) -> last_adv_time
                    # and Building 2 (Ninjutsu School) -> last_basic_time, resetting silver harvest CD so bubbles work immediately
                    cur.execute("UPDATE player_buildings SET last_adv_time = last_produce_time, last_produce_time = 0 WHERE building_id = 1")
                    cur.execute("UPDATE player_buildings SET last_basic_time = last_produce_time, last_produce_time = 0 WHERE building_id = 2")
                    conn.commit()
                    print("[+] Added last_adv_time column and separated silver harvest CD on player_buildings.", flush=True)
            except Exception as ePb:
                print(f"[i] Note on player_buildings column check: {ePb}", flush=True)

            try:
                for pn_col, pn_ddl in [
                    ("pending_jutsu_id", "INT DEFAULT 0"),
                    ("jutsu_sstar", "TEXT NULL"),
                    ("slv", "INT NOT NULL DEFAULT 0"),
                    ("star_pt", "INT NOT NULL DEFAULT 0"),
                    ("qlv", "INT NOT NULL DEFAULT 0"),
                ]:
                    cur.execute(f"SHOW COLUMNS FROM player_ninjas LIKE '{pn_col}'")
                    if not cur.fetchone():
                        cur.execute(f"ALTER TABLE player_ninjas ADD COLUMN {pn_col} {pn_ddl}")
                        conn.commit()
                        print(f"[+] Added {pn_col} column to player_ninjas table.", flush=True)
            except Exception as ePn:
                print(f"[i] Note on player_ninjas column check: {ePn}", flush=True)

            try:
                for u_col, u_ddl in [
                    ("spoint", "INT DEFAULT 0"),
                    ("gacha_pity", "INT DEFAULT 0"),
                    ("crane_pity", "INT DEFAULT 0"),
                    ("adv_progress", "TEXT NULL"),
                    ("ramen_claim_slot", "VARCHAR(32) NULL"),
                    ("arena_points", "INT DEFAULT 0"),
                ]:
                    cur.execute(f"SHOW COLUMNS FROM users LIKE '{u_col}'")
                    if not cur.fetchone():
                        cur.execute(f"ALTER TABLE users ADD COLUMN {u_col} {u_ddl}")
                        conn.commit()
                        print(f"[+] Added {u_col} column to users table.", flush=True)
                        if u_col == "adv_progress":
                            # Credit any player who already performed a free/paid Advance Capture while gacha_pity was 0
                            cur.execute("""
                                UPDATE users u
                                INNER JOIN player_buildings pb ON pb.user_id = u.id AND pb.building_id = 1
                                SET u.gacha_pity = 1
                                WHERE COALESCE(u.gacha_pity, 0) = 0 AND COALESCE(pb.last_adv_time, 0) > 0
                            """)
                            conn.commit()
            except Exception as eUsr:
                print(f"[i] Note on users extra columns check: {eUsr}", flush=True)
        conn.close()
        print("[+] Verified authentic player formation in database.", flush=True)
    except Exception as eDB:
        print(f"[!] Initial DB formation check: {eDB}", flush=True)

    candidate_ports = [
        int(os.environ.get('GAME_WS_PORT', 18080)),
        18080,
        28080,
        38080,
        48080,
        19001,
        6001,
        8080
    ]
    seen = set()
    ports_to_try = [p for p in candidate_ports if not (p in seen or seen.add(p))]

    server_main = None
    bound_port = None
    bound_host = None

    for host in ["0.0.0.0", "127.0.0.1"]:
        for p in ports_to_try:
            try:
                server_main = await serve(
                    handler,
                    host,
                    p,
                    compression=None,
                    ping_interval=None,
                    max_size=None
                )
                bound_port = p
                bound_host = host
                print(f"[+] Successfully listening on ws://{host}:{p}/nadsocket", flush=True)
                break
            except Exception as e:
                print(f"[i] Could not bind ws://{host}:{p}/nadsocket ({e}), trying next...", flush=True)
        if server_main:
            break

    if not server_main:
        raise RuntimeError("Failed to bind any WebSocket port on host!")

    # Write bound port to .game_port file
    port_file = os.path.join(os.path.dirname(os.path.abspath(__file__)), '.game_port')
    try:
        with open(port_file, 'w', encoding='utf-8') as pf:
            pf.write(str(bound_port))
            pf.flush()
            os.fsync(pf.fileno())
    except Exception:
        pass

    await asyncio.Future()  # run forever

if __name__ == "__main__":
    asyncio.run(main())

