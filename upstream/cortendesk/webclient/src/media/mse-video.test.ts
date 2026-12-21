import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { VideoFrame } from '../gen/message';
import { ForwardingVideoPipeline, UNDECODABLE_GAP_MS, UNDECODABLE_MS } from './mse-video';

const START = 1_000_000;
const STEP = 500;

function one(key: boolean): { data: Uint8Array; key: boolean; pts: bigint } {
  return { data: new Uint8Array([1, 2, 3]), key, pts: 0n };
}

function h264(key = true): VideoFrame {
  return VideoFrame.fromPartial({ union: { $case: 'h264s', h264s: { frames: [one(key)] } }, display: 0 });
}

function vp9(): VideoFrame {
  return VideoFrame.fromPartial({ union: { $case: 'vp9s', vp9s: { frames: [one(true)] } }, display: 0 });
}

function pipeline() {
  const emit = vi.fn();
  const refresh = vi.fn();
  const undecodable = vi.fn();
  const p = new ForwardingVideoPipeline(emit, refresh);
  p.onUndecodable = undecodable;
  return { p, emit, refresh, undecodable };
}

/** The device keeps sending its codec: one frame every STEP milliseconds, from `from` to `to`. */
function stream(p: ForwardingVideoPipeline, from: number, to: number): number {
  let sent = 0;
  for (let t = from; t < to; t += STEP) {
    vi.setSystemTime(t);
    p.pushFrame(vp9());
    sent += 1;
  }
  return sent;
}

describe('ForwardingVideoPipeline (plain-HTTP path, H.264 only)', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    vi.setSystemTime(START);
  });
  afterEach(() => vi.useRealTimers());

  it('forwards H.264 from its first key frame, asking for one until then', () => {
    const { p, emit, refresh, undecodable } = pipeline();
    p.pushFrame(h264(false));
    expect(emit).not.toHaveBeenCalled();
    expect(refresh).toHaveBeenCalledTimes(1);
    p.pushFrame(h264());
    p.pushFrame(h264(false));
    expect(emit).toHaveBeenCalledTimes(2);
    expect(undecodable).not.toHaveBeenCalled();
  });

  it('asks for a refresh while the device sends another codec, then reports it once and stops', () => {
    const { p, refresh, undecodable } = pipeline();
    const sent = stream(p, START, START + UNDECODABLE_MS);
    expect(sent).toBe(UNDECODABLE_MS / STEP);
    expect(refresh).toHaveBeenCalledTimes(sent);
    expect(undecodable).not.toHaveBeenCalled();

    vi.setSystemTime(START + UNDECODABLE_MS);
    p.pushFrame(vp9());
    expect(undecodable).toHaveBeenCalledExactlyOnceWith('vp9s');

    // Nothing this page can do shows it: no more refresh requests, one report.
    p.pushFrame(vp9());
    p.pushFrame(vp9());
    expect(undecodable).toHaveBeenCalledTimes(1);
    expect(refresh).toHaveBeenCalledTimes(sent);
  });

  it('counts from the start again when an H.264 frame arrives in between', () => {
    const { p, refresh, undecodable } = pipeline();
    stream(p, START, START + UNDECODABLE_MS - STEP);
    p.pushFrame(h264());
    stream(p, START + UNDECODABLE_MS - STEP, START + 2 * UNDECODABLE_MS - STEP);
    expect(undecodable).not.toHaveBeenCalled();
    expect(refresh).toHaveBeenCalledTimes(2 * (UNDECODABLE_MS / STEP) - 1);

    vi.setSystemTime(START + 2 * UNDECODABLE_MS - STEP);
    p.pushFrame(vp9());
    expect(undecodable).toHaveBeenCalledTimes(1);
  });

  it('starts the window again after a stall, so two lone frames far apart do not end the session', () => {
    const { p, undecodable } = pipeline();
    p.pushFrame(vp9());
    const back = START + UNDECODABLE_MS + 10 * UNDECODABLE_GAP_MS;
    vi.setSystemTime(back);
    p.pushFrame(vp9());
    expect(undecodable).not.toHaveBeenCalled();

    stream(p, back + STEP, back + UNDECODABLE_MS - STEP);
    expect(undecodable).not.toHaveBeenCalled();

    vi.setSystemTime(back + UNDECODABLE_MS);
    p.pushFrame(vp9());
    expect(undecodable).toHaveBeenCalledTimes(1);
  });

  it('forgets the window when it is reset', () => {
    const { p, undecodable } = pipeline();
    stream(p, START, START + UNDECODABLE_MS - STEP);
    p.reset();
    stream(p, START + UNDECODABLE_MS - STEP, START + 2 * UNDECODABLE_MS - STEP);
    expect(undecodable).not.toHaveBeenCalled();

    vi.setSystemTime(START + 2 * UNDECODABLE_MS - STEP);
    p.pushFrame(vp9());
    expect(undecodable).toHaveBeenCalledTimes(1);
  });

  it('does nothing once closed', () => {
    const { p, emit, refresh, undecodable } = pipeline();
    p.close();
    p.pushFrame(vp9());
    expect(refresh).not.toHaveBeenCalled();
    expect(undecodable).not.toHaveBeenCalled();
    expect(emit).not.toHaveBeenCalled();
  });
});
