(function(){
  const data = chartData; // ambil dari PHP yang dilempar di index.php
  const canvas = document.getElementById('chart');
  if(!canvas) return;
  const ctx = canvas.getContext('2d');

  const w = canvas.width = canvas.clientWidth * devicePixelRatio;
  const h = canvas.height = canvas.clientHeight * devicePixelRatio;
  ctx.scale(devicePixelRatio, devicePixelRatio);

  const padding=30; const cw=canvas.clientWidth; const ch=220;
  const max = Math.max(...data);
  ctx.clearRect(0,0,cw,ch);

  // axes
  ctx.beginPath();
  ctx.moveTo(padding,ch-padding);
  ctx.lineTo(cw-padding,ch-padding);
  ctx.strokeStyle='#e6eefb';
  ctx.stroke();

  // line
  ctx.beginPath();
  data.forEach((v,i)=>{
    const x = padding + (i*((cw-padding*2)/(data.length-1)));
    const y = (ch-padding) - ((v/max)*(ch-padding*1.2));
    if(i===0) ctx.moveTo(x,y); else ctx.lineTo(x,y);
  });
  ctx.strokeStyle='#2a89ff';
  ctx.lineWidth=2;
  ctx.stroke();

  // points
  data.forEach((v,i)=>{
    const x = padding + (i*((cw-padding*2)/(data.length-1)));
    const y = (ch-padding) - ((v/max)*(ch-padding*1.2));
    ctx.beginPath();
    ctx.arc(x,y,3,0,Math.PI*2);
    ctx.fillStyle='#2a89ff';
    ctx.fill();
  });
})();
