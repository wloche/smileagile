"""
Build public/favicon.ico, for the legacy browsers: one 32-bit BMP image per PNG given (8-bit RGBA, non interlaced),
the oldest format of an icon, read by every browser. No imaging library needed (Photoshop can't save an .ico).

Usage, from the round favicons (16 and 48 pixels: scaled down with sips):
    sips -z 16 16 public/assets/images/favicon-v2-128.png --out /tmp/favicon-16.png
    sips -z 48 48 public/assets/images/favicon-v2-128.png --out /tmp/favicon-48.png
    python3 scripts/favicons/favicon-ico.py public/favicon.ico /tmp/favicon-16.png public/assets/images/favicon-v2-32.png /tmp/favicon-48.png
"""
import struct, sys, zlib

def read_png(path):
    data = open(path, 'rb').read()
    assert data[:8] == b'\x89PNG\r\n\x1a\n'
    pos, idat = 8, b''
    while pos < len(data):
        length, kind = struct.unpack('>I4s', data[pos:pos + 8])
        chunk = data[pos + 8:pos + 8 + length]
        if kind == b'IHDR':
            w, h, depth, ctype, _, _, interlace = struct.unpack('>IIBBBBB', chunk)
            assert (depth, ctype, interlace) == (8, 6, 0), (depth, ctype, interlace)
        elif kind == b'IDAT':
            idat += chunk
        pos += 12 + length
    raw, stride, rows, prev = zlib.decompress(idat), w * 4, [], bytearray(w * 4)
    for y in range(h):
        f, line = raw[y * (stride + 1)], bytearray(raw[y * (stride + 1) + 1:(y + 1) * (stride + 1)])
        for x in range(stride):
            a = line[x - 4] if x >= 4 else 0
            b = prev[x]
            c = prev[x - 4] if x >= 4 else 0
            if f == 1: line[x] = (line[x] + a) & 255
            elif f == 2: line[x] = (line[x] + b) & 255
            elif f == 3: line[x] = (line[x] + (a + b) // 2) & 255
            elif f == 4:
                p = a + b - c; pa, pb, pc = abs(p - a), abs(p - b), abs(p - c)
                line[x] = (line[x] + (a if pa <= pb and pa <= pc else b if pb <= pc else c)) & 255
        rows.append(bytes(line)); prev = line
    return w, h, rows

def bmp(w, h, rows):
    header = struct.pack('<IiiHHIIiiII', 40, w, h * 2, 1, 32, 0, 0, 0, 0, 0, 0)
    pixels = b''.join(bytes(px for i in range(0, w * 4, 4) for px in (r[i + 2], r[i + 1], r[i], r[i + 3])) for r in reversed(rows))
    mask_stride = ((w + 31) // 32) * 4
    mask = b''
    for r in reversed(rows):
        bits = bytearray(mask_stride)
        for x in range(w):
            if r[x * 4 + 3] == 0:
                bits[x // 8] |= 0x80 >> (x % 8)
        mask += bytes(bits)
    return header + pixels + mask

out, images = sys.argv[1], [read_png(p) for p in sys.argv[2:]]
blobs = [bmp(*img) for img in images]
ico, offset = struct.pack('<HHH', 0, 1, len(blobs)), 6 + 16 * len(blobs)
for (w, h, _), blob in zip(images, blobs):
    ico += struct.pack('<BBBBHHII', w % 256, h % 256, 0, 0, 1, 32, len(blob), offset)
    offset += len(blob)
open(out, 'wb').write(ico + b''.join(blobs))
