"""Build Poffy's original SVG scenery from simple, pixel-aligned shapes."""
from pathlib import Path
import random

random.seed(12)
parts = ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 720" shape-rendering="crispEdges">', '''<defs>
<linearGradient id="sky" x2="0" y2="1"><stop stop-color="#0c152b"/><stop offset=".6" stop-color="#293554"/><stop offset="1" stop-color="#603047"/></linearGradient>
<linearGradient id="wall" x2="1" y2="0"><stop stop-color="#223f58"/><stop offset="1" stop-color="#2f2448"/></linearGradient>
<pattern id="brick" width="32" height="16" patternUnits="userSpaceOnUse"><path d="M0 0H32M0 8H32M16 0V8M0 8V16" fill="none" stroke="#546078" stroke-opacity=".25" stroke-width="2"/></pattern>
<pattern id="tiles" width="32" height="12" patternUnits="userSpaceOnUse"><rect width="32" height="12" fill="#1c2440"/><rect width="29" height="4" fill="#6286a1"/><rect y="4" width="29" height="3" fill="#385775"/><rect x="27" y="7" width="2" height="5" fill="#426078"/></pattern>
</defs>''']

def rect(x, y, w, h, color, extra=''):
    parts.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" fill="{color}" {extra}/>')

def path(d, color):
    parts.append(f'<path d="{d}" fill="{color}"/>')

def platform(x, y, w):
    rect(x-4, y-4, w+8, 4, '#95ebde')
    rect(x, y, w, 14, 'url(#tiles)')
    rect(x+4, y+14, w-8, 6, '#101627')
    for px in range(x+12, x+w-8, 28):
        rect(px, y+14, 6, 8, '#3e4d6a')

def building(x, y, w, h, color):
    rect(x, y, w, h, color)
    rect(x, y, w, h, 'url(#brick)')
    rect(x+4, y, 4, h, '#5a7390')
    for wx in range(x+22, x+w-28, 42):
        for wy in range(y+32, y+h-35, 54):
            rect(wx-2, wy-2, 26, 34, '#445b75')
            rect(wx, wy, 22, 30, '#101b32')
            if random.random() > .65:
                rect(wx+2, wy+2, 18, 12, random.choice(['#5caeb6', '#d1808c', '#7191ad']))
            rect(wx, wy+16, 22, 2, '#3c4e68')
    platform(x-8, y, w+16)

def plant(x, y, color='#418c85'):
    rect(x, y-12, 3, 12, '#6c858c')
    for dx, dy in [(-8,-15),(-4,-23),(1,-29),(5,-19),(-10,-7),(7,-10)]:
        rect(x+dx, y+dy, 7, 7, color)
        rect(x+dx, y+dy, 3, 3, '#86baa6')

rect(0, 0, 1280, 720, 'url(#sky)')
# A distant moon, square stars and cloud banks.
path('M1000 64h48v8h12v44h-12v12h-48v-12h-12V76h12z', '#a2c5c8')
path('M1020 64h28v8h12v44h-12v12h-28v-8h-12V72h12z', '#7cabb9')
for _ in range(55):
    x, y = random.randrange(10,1270,4), random.randrange(14,280,4)
    rect(x,y,2,2,random.choice(['#81a5b8','#4c6f8d','#c2d6d7']))
for x,y,w in [(70,110,190),(340,180,150),(790,150,170),(1100,230,180)]:
    path(f'M{x} {y}h24v-8h40v-8h48v8h40v8h{w-152}v16H{x}z', '#354660')
# Mountain silhouettes locate the town in a valley.
path('M0 430V310h35v-20h40v-24h40v-30h40v26h45v26h50v30h45v24h80v40h80v48z', '#21334e')
path('M670 430v-52h65v-30h60v-28h60v-36h48v-30h40v-28h48v40h45v28h55v36h50v20h80v80z', '#253c54')
# Distant buildings recede behind the playable foreground.
for x,y,w in [(0,330,110),(125,280,100),(235,360,110),(360,304,130),(510,395,90),(630,300,140),(795,350,90),(925,285,135),(1090,330,100),(1210,260,100)]:
    rect(x,y,w,720-y,'#182b43')
    rect(x+8,y-10,w-16,10,'#213951')
    for wx in range(x+14,x+w-10,22):
        for wy in range(y+20,650,32):
            rect(wx,wy,8,12,'#2e5368' if random.random()>.3 else '#48657b')
# Utility wires, antenna and water tank.
path('M0 248h150v4h80v4h90v4h120v-4h90v-4h120v-4h150v4h130v4h120v-4h130v-4h100v4H0z','#111d32')
rect(110,210,4,155,'#3c536a'); rect(90,220,44,4,'#7997a7')
rect(98,198,28,4,'#4f7286'); rect(114,185,4,25,'#72b9b9')
# Town foreground: open rooftops and lit shop fronts.
building(-25,460,220,260,'url(#wall)')
building(260,558,240,162,'url(#wall)')
building(820,472,208,248,'url(#wall)')
building(1090,390,210,330,'url(#wall)')
rect(1145,321,70,58,'#375971'); rect(1139,321,82,6,'#80a8b4'); rect(1145,371,70,8,'#23354e')
rect(1150,379,4,12,'#728b9e'); rect(1206,379,4,12,'#728b9e')
# Slatted awnings and neon window frames.
for x,y,w in [(0,610,170),(843,605,160),(1120,556,150)]:
    rect(x,y,w,10,'#95c0c3')
    for i in range(0,w,12):
        rect(x+i,y,6,16,'#4a6389')
    rect(x+8,y+20,w-16,58,'#10182c')
    rect(x+12,y+24,w-24,3,'#56dce0')
    rect(x+12,y+24,3,45,'#56dce0')
    rect(x+w-15,y+24,3,45,'#c55d93')
# Floating platforms and ladder, familiar side-scroller cues.
platform(204,430,116); platform(600,530,130); platform(1000,350,96)
rect(727,542,5,150,'#678397'); rect(754,542,5,150,'#678397')
for y in range(550,690,14): rect(732,y,22,3,'#446580')
# Lamps and planters.
for x,y in [(182,460),(800,690),(1070,690)]:
    rect(x,y-92,5,92,'#617b92'); rect(x-12,y-96,29,5,'#8bacbb')
    rect(x-8,y-91,21,9,'#a1f5e3'); rect(x-4,y-82,13,4,'#52b3b8')
for x,y in [(25,456),(286,554),(420,554),(840,468),(985,468),(1110,386),(642,526)]: plant(x,y)
for x,y in [(100,438),(360,536),(930,450)]:
    rect(x,y,26,20,'#885666'); rect(x+2,y+2,22,3,'#c38694'); plant(x+12,y,'#5b9b91')
# Continuous tile pavement grounds the scene.
platform(0,692,1280)
rect(0,714,1280,6,'#101627')
parts.append('</svg>')
Path('public/images/pixel-town.svg').write_text('\n'.join(parts))
