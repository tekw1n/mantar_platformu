// Quality tier choice and the automatic step-down. No three.js import: checked with plain node.

/**
 * high: desktop. balanced: the same geometry, cheaper rendering, for weak desktops. performance: phones and tablets.
 * cores / memory may be unknown (Firefox and Safari have no deviceMemory): unknown never counts as weak.
 */
export function pickTier({ compact, cores, memory }) {
  if (compact) return 'performance';
  return (cores && cores <= 4) || (memory && memory <= 4) ? 'balanced' : 'high';
}

/**
 * Feed it the time between rendered frames; true means "render cheaper now". The first frames (shader compile) and long
 * gaps (hidden tab, stage off screen) are ignored. limit sits above 33 ms, so a 30 Hz power-saving cap is not "slow".
 */
export function createGovernor({ skip = 30, size = 60, limit = 36, maxGap = 250, onWindow = () => {} } = {}) {
  let seen = 0;
  let window = [];
  return (dt) => {
    if (dt > maxGap || ++seen <= skip) return false;
    window.push(dt);
    if (window.length < size) return false;
    const median = window.sort((a, b) => a - b)[size >> 1];
    window = [];
    onWindow(median); // live frame time, also read on a real phone
    return median > limit;
  };
}
