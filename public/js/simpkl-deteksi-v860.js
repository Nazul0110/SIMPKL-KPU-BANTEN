(function (scope) {
  'use strict';
  function build(buffer) {
    const view = new DataView(buffer);
    if (view.byteLength !== 209688 || view.getInt32(0, true) !== 6 ||
        view.getInt32(8, true) !== 6 || view.getInt32(12, true) !== 468 ||
        view.getInt32(16, true) !== 4096 || view.getInt32(20, true) !== 16) {
      throw new Error('Model wajah tidak sesuai.');
    }
    const nodes = new Int8Array(buffer);
    const values = new Int16Array(468 * 64);
    const thresholds = new Int32Array(468);
    for (let i = 0; i < 468; i++) {
      const off = 24 + 448 * i;
      thresholds[i] = view.getInt32(off + 444, true);
      for (let j = 0; j < 64; j++) values[64*i + j] = view.getInt16(off + 316 + 2*j, true);
    }

    function score(gray, width, origin, side) {
      let total = 0;
      for (let i = 0, base = 24; i < 468; i++, base += 448) {
        let node = 1;
        while (node < 64) {
          const p = base + (node - 1) * 4;
          const a = origin + ((nodes[p] * side) >> 8) * width + ((nodes[p+1] * side) >> 8);
          const b = origin + ((nodes[p+2] * side) >> 8) * width + ((nodes[p+3] * side) >> 8);
          node = node * 2 + (gray[a] - gray[b] <= nodes[base + 252 + node] ? 1 : 0);
        }
        total += values[i * 64 + node - 64];
        if (total <= thresholds[i]) return 0;
      }
      return total - thresholds[467];
    }

    return function detect(gray, width, height) {
      const small = Math.min(width, height);
      const hits = [];
      for (let s = Math.max(20, Math.round(small * 0.16)); s <= small; s = Math.round(s * 1.15)) {
        const edge = Math.ceil(s / 2);
        const step = Math.max(2, Math.floor(s * 0.087));
        const top = edge + Math.trunc(((height - 2 * edge) % step) / 2);
        const left = edge + Math.trunc(((width - 2 * edge) % step) / 2);
        for (let y = top; y <= height - edge; y += step) {
          for (let x = left; x <= width - edge; x += step) {
            const q = score(gray, width, y * width + x, s);
            if (q > 0) hits.push({x, y, s, q});
            if (hits.length >= 640) return {state:'multiple'};
          }
        }
      }
      hits.sort((a,b) => b.q - a.q);
      const groups = [];
      for (const h of hits) {
        const group = groups.find(g => Math.hypot(g.x - h.x, g.y - h.y) < 0.42 * Math.max(g.s, h.s));
        if (group) {
          group.sum += h.q;
          group.count++;
        } else {
          groups.push({...h, count:1, sum:h.q});
        }
      }
      const faces = groups.filter(g => g.count >= 2 && g.sum >= 8 * 4096);
      if (faces.length > 1) return {state:'multiple'};
      if (!faces.length) return {state:'none'};
      const f = faces[0];
      if (f.s < small * 0.205) return {state:'small'};
      const dx = (f.x - width / 2) / (Math.min(width * 0.37, small * 0.43));
      const dy = (f.y - height / 2) / (Math.min(height * 0.4, small * 0.52));
      return {state: dx*dx + dy*dy <= 1 ? 'ok' : 'center'};
    };
  }

  if (typeof document !== 'undefined') {
    scope.SimpklFace860 = build;
  } else {
    let detector;
    scope.onmessage = event => {
      const data = event.data;
      if (data.model) {
        detector = build(data.model);
        scope.postMessage({ready:true});
      } else {
        scope.postMessage(detector(data.gray, data.width, data.height));
      }
    };
  }
})(self);
