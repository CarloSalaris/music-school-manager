import mitt from "mitt";

// Logs every emit/listen in dev builds only; set to false to silence
const LOG_EVENTS = import.meta.dev;

const emitter = mitt();

export const sendEvent = (type: string, event?: unknown) => {
  if (LOG_EVENTS) {
    console.log(`Event emitted: ${type} with data:`, event);
  }
  emitter.emit(type, event);
};

export const useListen = (type: string, handler: (event: unknown) => void) => {
  if (LOG_EVENTS) {
    console.log(`Listener on: ${type}`);
  }
  emitter.on(type, handler);
};

export const useStopListen = (
  type: string,
  handler?: (event: unknown) => void,
) => {
  if (LOG_EVENTS) {
    console.log(`Listener off: ${type}`);
  }
  emitter.off(type, handler);
};
