import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { VideoFrame } from '../gen/message';
import { ForwardingVideoPipeline, UNDECODABLE_MS } from './mse-video';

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

describe('ForwardingVideoPipeline (plain-HTTP path, H.264 only)', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    vi.setSystemTime(1_000_000);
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
    p.pushFrame(vp9());
    vi.setSystemTime(Date.now() + UNDECODABLE_MS / 2);
    p.pushFrame(vp9());
    expect(refresh).toHaveBeenCalledTimes(2);
    expect(undecodable).not.toHaveBeenCalled();

    vi.setSystemTime(Date.now() + UNDECODABLE_MS);
    p.pushFrame(vp9());
    expect(undecodable).toHaveBeenCalledExactlyOnceWith('vp9s');

    // Nothing this page can do shows it: no more refresh requests, one report.
    p.pushFrame(vp9());
    p.pushFrame(vp9());
    expect(undecodable).toHaveBeenCalledTimes(1);
    expect(refresh).toHaveBeenCalledTimes(2);
  });

  it('counts from the start again when an H.264 frame arrives in between', () => {
    const { p, refresh, undecodable } = pipeline();
    p.pushFrame(vp9());
    vi.setSystemTime(Date.now() + UNDECODABLE_MS - 1);
    p.pushFrame(h264());
    vi.setSystemTime(Date.now() + UNDECODABLE_MS - 1);
    p.pushFrame(vp9());
    expect(undecodable).not.toHaveBeenCalled();
    expect(refresh).toHaveBeenCalledTimes(2);

    vi.setSystemTime(Date.now() + UNDECODABLE_MS);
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
