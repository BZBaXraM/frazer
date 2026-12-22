// Loopback-only SMTP test receiver. Stores messages locally and never forwards them.
const net=require('net'),fs=require('fs'),path=require('path');
const output=path.resolve(__dirname,'../local-runtime/mail-capture');fs.mkdirSync(output,{recursive:true});
const server=net.createServer(socket=>{
 socket.setEncoding('utf8');socket.write('220 localhost Flazer local capture\r\n');
 let buffer='',inData=false,lines=[],from='',to=[];
 socket.on('data',chunk=>{buffer+=chunk;let end;while((end=buffer.indexOf('\r\n'))>=0){let line=buffer.slice(0,end);buffer=buffer.slice(end+2);
  if(inData){if(line==='.'){
   inData=false;
   let mode='accept';try{mode=fs.readFileSync(path.join(output,'mode.txt'),'utf8').trim();}catch{}
   if(mode==='reject'){socket.write('451 4.3.0 Local simulated delivery failure\r\n');continue;}
   const id=Date.now()+'-'+Math.random().toString(16).slice(2);const message=lines.join('\r\n');
   fs.writeFileSync(path.join(output,id+'.eml'),message);
   fs.appendFileSync(path.join(output,'envelopes.jsonl'),JSON.stringify({id,from,to,bytes:Buffer.byteLength(message)})+'\n');
   socket.write('250 2.0.0 Accepted locally\r\n');
  }else lines.push(line.startsWith('..')?line.slice(1):line);continue;}
  if(/^(EHLO|HELO)/i.test(line))socket.write('250-localhost\r\n250 8BITMIME\r\n');
  else if(/^MAIL FROM:/i.test(line)){from=line.slice(10);to=[];socket.write('250 OK\r\n');}
  else if(/^RCPT TO:/i.test(line)){to.push(line.slice(8));socket.write('250 OK\r\n');}
  else if(/^DATA$/i.test(line)){lines=[];inData=true;socket.write('354 End with dot\r\n');}
  else if(/^QUIT$/i.test(line)){socket.end('221 Bye\r\n');}
  else if(/^RSET$/i.test(line)){lines=[];to=[];socket.write('250 OK\r\n');}
  else socket.write('250 OK\r\n');
 }});socket.on('error',()=>{});
});
server.listen(1025,'127.0.0.1',()=>process.stdout.write('Local SMTP capture on 127.0.0.1:1025\n'));
