(() => {
  'use strict';
  const app = document.getElementById('graph-app');
  if (!app) return;
  const svg = document.getElementById('graph-svg'), panel = document.getElementById('graph-detail');
  const status = document.getElementById('graph-status');
  const ns = 'http://www.w3.org/2000/svg';
  const colors = {collection:'#145843',document:'#509173',version:'#b58b43',section:'#bdab76',chunk:'#668bac',entity:'#a279a6'};
  let data, map, layer, lineEls = [], nodeEls = [], drag = null, pan = null, view = [0,0,1000,650];
  const make = (tag, attrs = {}) => { const e = document.createElementNS(ns, tag); for (const [k,v] of Object.entries(attrs)) e.setAttribute(k,v); return e; };
  const text = (tag, content) => { const e = document.createElement(tag); e.textContent = content; return e; };
  const source = (chunk) => { const a = text('a','Mở đoạn chứng cứ ↗'); a.href = app.dataset.source+'/'+Number(chunk); a.target='_blank'; a.rel='noopener'; a.className='ai-link'; return a; };
  function detailNode(n) {
    panel.replaceChildren(text('h3', n.label), text('p','Loại node: '+n.kind));
    if (n.chunk_id) panel.append(source(n.chunk_id));
    const related = data.edges.filter(e=>e.source_id===n.id||e.target_id===n.id);
    panel.append(text('p',related.length+' quan hệ trong góc nhìn này.'));
    for (const e of related.slice(0,15)) {
      const b=text('button',e.relation+' → '+(map.get(e.target_id===n.id?e.source_id:e.target_id)?.label||''));
      b.type='button'; b.className='ai-conversation ai-link'; b.onclick=()=>detailEdge(e); panel.append(b);
    }
  }
  function detailEdge(e) {
    panel.replaceChildren(text('h3',e.relation),text('p',(map.get(e.source_id)?.label||'')+' → '+(map.get(e.target_id)?.label||'')));
    panel.append(text('p','Nguồn tạo: '+({ai:'AI đề xuất',manual:'Người dùng',structural:'Cấu trúc tài liệu'}[e.origin]||e.origin)));
    panel.append(text('p',e.status==='approved'?'Đã xác nhận':'Chờ người quản lý duyệt'));
    if(e.evidence_quote) panel.append(text('blockquote',e.evidence_quote));
    if(e.evidence_chunk_id)panel.append(source(e.evidence_chunk_id));
    if(data.can_manage&&e.origin==='ai') {
      for(const [value,label] of [['approved','Xác nhận'],['rejected','Loại bỏ']]) {
        const f=document.createElement('form');f.method='post';f.action=app.dataset.review+'/'+e.id;f.className='ai-top';
        for(const [name,val] of [['_token',document.querySelector('meta[name="ai-csrf"]').content],['_method','PATCH'],['status',value]]) {
          const i=document.createElement('input');i.type='hidden';i.name=name;i.value=val;f.append(i);
        }
        const b=text('button',label);b.className='ai-button secondary';f.append(b);panel.append(f);
      }
    }
  }
  function update() {
    for(const [e,line] of lineEls) {
      const a=map.get(e.source_id),b=map.get(e.target_id);
      line.setAttribute('x1',a.x);line.setAttribute('y1',a.y);line.setAttribute('x2',b.x);line.setAttribute('y2',b.y);
    }
    for(const [n,g] of nodeEls)g.setAttribute('transform','translate('+n.x+','+n.y+')');
  }
  function filter() {
    const q=document.getElementById('graph-search').value.toLocaleLowerCase('vi');
    const mode=document.getElementById('graph-filter').value;
    for(const [e,l]of lineEls)l.style.display=mode==='all'||e.status===mode?'':'none';
    for(const [n,g]of nodeEls)g.style.opacity=!q||n.label.toLocaleLowerCase('vi').includes(q)?'1':'.12';
  }
  function pt(event) {
    const matrix=svg.getScreenCTM();const p=new DOMPoint(event.clientX,event.clientY);
    return p.matrixTransform(matrix.inverse());
  }
  function draw() {
    svg.replaceChildren();layer=make('g');svg.append(layer);
    map=new Map(data.nodes.map((n,i)=>[n.id,{...n,x:500+240*Math.cos(i*2.39996)*Math.sqrt((i+1)/data.nodes.length),y:320+240*Math.sin(i*2.39996)*Math.sqrt((i+1)/data.nodes.length)}]));
    data.edges=data.edges.filter(e=>map.has(e.source_id)&&map.has(e.target_id));
    lineEls=[];nodeEls=[];
    for(const e of data.edges) {
      const l=make('line',{stroke:e.status==='proposed'?'#ba9ac1':'#c3d0c5','stroke-width':e.origin==='structural'?1.4:2.2,'stroke-dasharray':e.status==='proposed'?'5 4':'',tabindex:0,role:'button'});
      l.style.cursor='pointer';const title=make('title');title.textContent=e.relation;l.append(title);
      l.onclick=()=>detailEdge(e);l.onkeydown=ev=>{if(ev.key==='Enter')detailEdge(e)};layer.append(l);lineEls.push([e,l]);
    }
    for(const n of map.values()) {
      const g=make('g',{tabindex:0,role:'button','aria-label':n.label});g.style.cursor='pointer';
      const r=n.kind==='collection'?15:n.kind==='document'?12:8;
      g.append(make('circle',{r,fill:colors[n.kind]||'#777',stroke:'#fff','stroke-width':2}));
      const label=make('text',{x:r+5,y:4,'font-size':10,fill:'#375448'});label.textContent=n.label.length>24?n.label.slice(0,24)+'…':n.label;g.append(label);
      const title=make('title');title.textContent=n.kind+': '+n.label;g.append(title);
      g.onpointerdown=ev=>{ev.stopPropagation();drag=n;g.setPointerCapture(ev.pointerId)};
      g.onpointermove=ev=>{if(drag===n){const p=pt(ev);n.x=p.x;n.y=p.y;update()}};
      g.onpointerup=()=>{drag=null;detailNode(n)};
      g.onkeydown=ev=>{if(ev.key==='Enter')detailNode(n)};
      layer.append(g);nodeEls.push([n,g]);
    }
    // Bounded force layout; no external graph library or CDN dependency.
    const nodes=[...map.values()];
    for(let tick=0;tick<100;tick++) {
      const force=new Map(nodes.map(n=>[n.id,{x:(500-n.x)*.002,y:(320-n.y)*.002}]));
      for(let i=0;i<nodes.length;i++)for(let j=i+1;j<nodes.length;j++) {
        const a=nodes[i],b=nodes[j],dx=a.x-b.x,dy=a.y-b.y,d2=Math.max(dx*dx+dy*dy,60),k=380/d2;
        force.get(a.id).x+=dx*k;force.get(a.id).y+=dy*k;force.get(b.id).x-=dx*k;force.get(b.id).y-=dy*k;
      }
      for(const e of data.edges) {
        const a=map.get(e.source_id),b=map.get(e.target_id),dx=b.x-a.x,dy=b.y-a.y,d=Math.max(Math.hypot(dx,dy),1),k=(d-85)*.012/d;
        force.get(a.id).x+=dx*k;force.get(a.id).y+=dy*k;force.get(b.id).x-=dx*k;force.get(b.id).y-=dy*k;
      }
      for(const n of nodes){const f=force.get(n.id);n.x=Math.min(920,Math.max(50,n.x+f.x));n.y=Math.min(600,Math.max(50,n.y+f.y))}
    }
    update();filter();
    status.textContent=nodes.length?nodes.length+' node · '+data.edges.length+' quan hệ'+(data.limited?' · Góc nhìn giới hạn 300 node / 800 quan hệ':''):'Chưa có đồ thị. Hãy lập chỉ mục tài liệu trước.';
  }
  svg.onwheel=e=>{e.preventDefault();const scale=e.deltaY>0?1.1:.9;const p=pt(e);view=[p.x-(p.x-view[0])*scale,p.y-(p.y-view[1])*scale,Math.min(5000,Math.max(200,view[2]*scale)),Math.min(3250,Math.max(130,view[3]*scale))];svg.setAttribute('viewBox',view.join(' '))};
  svg.onpointerdown=e=>{if(e.target===svg||e.target===layer){pan={x:e.clientX,y:e.clientY,view:[...view]};svg.setPointerCapture(e.pointerId)}};
  svg.onpointermove=e=>{if(pan){const rect=svg.getBoundingClientRect();view=[pan.view[0]-(e.clientX-pan.x)*view[2]/rect.width,pan.view[1]-(e.clientY-pan.y)*view[3]/rect.height,view[2],view[3]];svg.setAttribute('viewBox',view.join(' '))}};
  svg.onpointerup=()=>pan=null;
  document.getElementById('graph-reset').onclick=()=>{view=[0,0,1000,650];svg.setAttribute('viewBox',view.join(' '))};
  document.getElementById('graph-search').oninput=filter;document.getElementById('graph-filter').onchange=filter;
  fetch(app.dataset.url,{headers:{Accept:'application/json'}}).then(r=>{if(!r.ok)throw Error();return r.json()}).then(d=>{data=d;draw()}).catch(()=>status.textContent='Không tải được đồ thị. Hãy kiểm tra quyền truy cập và tải lại trang.');
})();
