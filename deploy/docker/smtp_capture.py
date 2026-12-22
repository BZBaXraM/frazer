"""Loopback SMTP capture for this Docker acceptance stand; never forwards mail."""
import socketserver
import time
import uuid
from pathlib import Path

OUT = Path('/var/lib/flazer/mail')
OUT.mkdir(parents=True, exist_ok=True)

class SMTP(socketserver.StreamRequestHandler):
    def handle(self):
        self.request.settimeout(30)
        def reply(line):
            self.wfile.write((line + '\r\n').encode())
            self.wfile.flush()
        reply('220 localhost Flazer capture')
        while True:
            line = self.rfile.readline(16384)
            if not line:
                return
            command = line.decode('utf-8', 'replace').strip().upper()
            if command.startswith(('EHLO', 'HELO')):
                reply('250-localhost')
                reply('250 8BITMIME')
            elif command == 'DATA':
                reply('354 End with dot')
                data = []
                total = 0
                while True:
                    part = self.rfile.readline(16384)
                    if not part:
                        return
                    if part == b'.\r\n':
                        break
                    total += len(part)
                    if total > 4 * 1024 * 1024:
                        reply('552 Too large')
                        return
                    data.append(part[1:] if part.startswith(b'..') else part)
                mode = OUT / 'mode.txt'
                if mode.exists() and mode.read_text().strip() == 'reject':
                    reply('451 Local simulated failure')
                else:
                    (OUT / f'{time.time_ns()}-{uuid.uuid4().hex}.eml').write_bytes(b''.join(data))
                    reply('250 Accepted locally')
            elif command == 'QUIT':
                reply('221 Bye')
                return
            else:
                reply('250 OK')

class Server(socketserver.ThreadingTCPServer):
    allow_reuse_address = True
    daemon_threads = True

with Server(('127.0.0.1', 1025), SMTP) as server:
    server.serve_forever()
