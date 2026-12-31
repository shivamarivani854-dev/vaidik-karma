"""Installs the test APK on an emulator and uses it like a customer: connect, pick a kit, log in, order and pay.
Run by .github/workflows/test-apk.yml. Needs the backend on port 8000 with sample data."""
import os, re, subprocess, sys, time

OUT = os.environ.get('OUT', 'screens')
APP = 'in.vaidikkarma.app.test'
os.makedirs(OUT, exist_ok=True)
count = 0


def adb(*a, **k):
    return subprocess.run(['adb', *a], capture_output=True, timeout=90, **k).stdout


def shot(name):
    global count
    count += 1
    open(f'{OUT}/{count:02d}-{name}.png', 'wb').write(adb('exec-out', 'screencap', '-p'))


def nodes():
    adb('shell', 'uiautomator', 'dump', '/sdcard/ui.xml')
    xml = adb('exec-out', 'cat', '/sdcard/ui.xml').decode('utf-8', 'ignore')
    out = []
    for n in re.findall(r'<node [^>]*>', xml):
        g = lambda k: (re.search(rf' {k}="([^"]*)"', n) or [0, ''])[1]
        b = list(map(int, re.findall(r'-?\d+', g('bounds'))))
        if len(b) == 4 and b[2] > b[0] and b[3] > b[1]:
            out.append({'text': g('text') + ' ' + g('content-desc'), 'edit': 'EditText' in g('class'), 'x': (b[0] + b[2]) // 2, 'y': (b[1] + b[3]) // 2})
    return out


def find(what, wait=40, edit=False, last=False):
    end = time.time() + wait
    while time.time() < end:
        hits = [n for n in nodes() if (n['edit'] if edit else what in n['text'])]
        if hits:
            return hits[-1 if last else 0]
        time.sleep(1.5)
    shot('stuck')
    sys.exit(f'Not found on screen: {what!r}. Seen: ' + ' | '.join(n['text'].strip() for n in nodes() if n['text'].strip())[:900])


def keyboard_top():
    """Where the keyboard starts, or None when it is closed."""
    tops = re.findall(r'type=ime frame=\[\d+,(\d+)\]\[\d+,\d+\][^\n]*visible=true', adb('shell', 'dumpsys', 'window').decode('utf-8', 'ignore'))
    return min(map(int, tops)) if tops else None


def tap(what, **k):
    n = find(what, **k)
    top = keyboard_top()
    if top and n['y'] >= top:
        shot('covered')
        sys.exit(f"{what!r} is covered by the keyboard (it is at {n['y']}, the keyboard starts at {top})")
    adb('shell', 'input', 'tap', str(n['x']), str(n['y']))
    print('tapped', what, flush=True)
    time.sleep(1.5)


def write(value):
    tap('text box', edit=True)
    adb('shell', 'input', 'text', value)
    time.sleep(1)


def swipe():
    adb('shell', 'input', 'swipe', '500', '1500', '500', '700', '300')
    time.sleep(1.2)


adb('install', '-r', sys.argv[1])
adb('shell', 'settings', 'put', 'secure', 'show_ime_with_hard_keyboard', '1')
adb('logcat', '-c')
adb('shell', 'monkey', '-p', APP, '-c', 'android.intent.category.LAUNCHER', '1')
find('192.168', wait=90); shot('connect')
write('10.0.2.2'); adb('shell', 'input', 'keyevent', '66'); time.sleep(3)
if any('Connect to your computer' in n['text'] or 'कंप्यूटर से जोड़ें' in n['text'] for n in nodes()):
    adb('shell', 'input', 'keyevent', '111'); time.sleep(1); tap('जोड़ें', last=True)
tap('English', wait=60); shot('welcome')
tap('I need samagri'); find('Which puja is it?'); time.sleep(2); shot('home')
tap('Satyanarayan Katha'); find('Samagri list'); shot('kit')
tap('Add kit to cart'); find('Mobile number'); shot('login')
write('9999900001')
print('Keyboard starts at', keyboard_top(), flush=True)
if keyboard_top() is None:
    sys.exit('The keyboard did not open, so this run cannot show whether it covers the button.')
tap('Get a code', last=True); find('6-digit code'); shot('code')
write('123456'); find('Pandit discount', wait=60); shot('cart')
tap('Next: delivery'); find('When does the puja begin?'); shot('checkout')
tap('Tomorrow'); time.sleep(1); shot('time')
# Slide the row of times until 6 pm shows. An evening puja has free delivery times whatever hour this test runs at.
swipe()
for _ in range(12):
    row = [n for n in nodes() if re.search(r'\b\d{1,2}(:30)? [ap]m\b', n['text']) and '–' not in n['text']]
    if any(re.search(r'\b6 pm', n['text']) for n in row):
        break
    y = str(row[0]['y']) if row else '1200'
    adb('shell', 'input', 'swipe', '900', y, '250', y, '250')
    time.sleep(1)
tap('6 pm'); time.sleep(3); shot('slot')
for _ in range(8):
    if any('Pay ₹' in n['text'] for n in nodes()):
        break
    time.sleep(1.5)
tap('Pay ₹', last=True); find('Payment succeeds'); shot('pay')
tap('Payment succeeds'); find('Order placed'); shot('placed')
log = adb('logcat', '-d', '-s', 'ReactNativeJS:E', 'AndroidRuntime:E').decode('utf-8', 'ignore')
errors = [l for l in log.splitlines() if ' E ' in l]
print('Errors in the app log:', len(errors), *errors[:15], sep='\n')
sys.exit(1 if any('FATAL' in l for l in errors) else 0)
