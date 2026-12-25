import React from 'react';

// Draws a laptop taken apart into four layers. CSS lifts the layers and puts them back.
const W = 250;
const D = 170;
// Turns a flat W x D drawing into an isometric plane.
const iso = 'matrix(.866 .5 -.866 .5 0 0)';

function Slab({ thickness, side, top, edge, children }) {
  return (
    <>
      {Array.from({ length: thickness }, (_, i) => (
        <g key={i} transform={`translate(0 ${-i}) ${iso}`}>
          <rect width={W} height={D} rx="16" fill={side} />
        </g>
      ))}
      <g transform={`translate(0 ${-thickness}) ${iso}`}>
        <rect width={W} height={D} rx="16" fill={top} stroke={edge} strokeWidth="1.5" />
        {children}
      </g>
    </>
  );
}

const battery = [0, 1, 2, 3].map((i) => (
  <rect
    key={i}
    className="cell"
    style={{ '--i': i }}
    x={24 + i * 52}
    y="92"
    width="46"
    height="58"
    rx="7"
  />
));

const board = (
  <>
    <path className="trace" d="M88 120h30l66-66M196 74v28M150 98V60h26M226 74v44" />
    <rect x="176" y="22" width="54" height="52" rx="6" fill="#0a2c30" stroke="#8ed3bd" />
    <rect x="190" y="35" width="26" height="26" rx="3" fill="#d4fa91" />
    {[98, 117].map((y) => (
      <rect key={y} x="112" y={y} width="120" height="11" rx="2" fill="#0a2c30" stroke="#8ed3bd" />
    ))}
    <rect x="112" y="136" width="84" height="22" rx="4" fill="#0a2c30" stroke="#8ed3bd" />
    <circle cx="54" cy="122" r="37" fill="#0a2c30" stroke="#8ed3bd" />
    <g className="rotor">
      {[0, 72, 144, 216, 288].map((a) => (
        <path
          key={a}
          transform={`rotate(${a} 54 122)`}
          d="M54 122c-5-13 0-28 13-33 6 12 0 26-13 33z"
        />
      ))}
      <circle cx="54" cy="122" r="7" />
    </g>
  </>
);

const keys = (
  <>
    {[0, 1, 2, 3].map((row) =>
      Array.from({ length: 11 }, (_, i) => (
        <rect
          key={row + '-' + i}
          x={18 + i * 19.7}
          y={16 + row * 18}
          width="16"
          height="14"
          rx="3"
          fill="#0d3638"
        />
      ))
    )}
    <rect x="76" y="88" width="98" height="14" rx="3" fill="#0d3638" />
    <rect x="82" y="112" width="86" height="46" rx="6" fill="#c3dcd4" />
  </>
);

const display = (
  <>
    <rect x="9" y="9" width={W - 18} height={D - 18} rx="9" fill="#0b3a3c" />
    <path className="beat" d="M24 88h48l14-40 26 78 20-54 10 16h84" />
    <rect className="scan" x="9" y="9" width="26" height={D - 18} />
  </>
);

export function RepairScene({ tr }) {
  const layers = [
    [tr('Battery', 'البطارية'), 12, '#123f42', '#1d5a59', '#3f8a80', battery],
    [tr('Cooling', 'التبريد'), 5, '#0c4a41', '#14695b', '#54a792', board],
    [tr('Keyboard', 'لوحة المفاتيح'), 8, '#8fb3a9', '#e3f0ea', '#ffffff', keys],
    [tr('Screen', 'الشاشة'), 7, '#0a2427', '#123236', '#7cc4b0', display],
  ];
  return (
    <svg className="scene" viewBox="-160 -312 500 540" direction="ltr" aria-hidden="true">
      <g className="ground" transform={`translate(0 14) ${iso}`}>
        <rect x="-14" y="-14" width={W + 28} height={D + 28} rx="28" />
      </g>
      {layers.map(([name, thickness, side, top, edge, art], i) => (
        <g className="layer" key={i} style={{ '--i': i }}>
          <Slab {...{ thickness, side, top, edge }}>{art}</Slab>
          <g className="callout">
            <path d="M222 118h26" />
            <circle cx="222" cy="118" r="3.5" />
            <text x="256" y="124">
              {name}
            </text>
          </g>
        </g>
      ))}
    </svg>
  );
}
