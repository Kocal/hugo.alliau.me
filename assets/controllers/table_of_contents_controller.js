/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";
import { findActiveHeadingId } from "../table_of_contents/active_heading.js";
import {
    isAtBottom,
    readHeadingPositions,
    readScrollOffset,
} from "../table_of_contents/heading_positions.js";
import {
    isTargetCurrent,
    markCurrentLink,
    readLinkHeadingIds,
    supportsTargetCurrent,
} from "../table_of_contents/links.js";

export default class extends Controller {
    static targets = ["link", "popover"];

    connect() {
        const native = supportsTargetCurrent(CSS);

        this.linkIds = readLinkHeadingIds(this.linkTargets);
        this.sync = native ? this.syncFromTargetCurrent : this.syncFromPositions;
        this.listeners = new AbortController();
        document.addEventListener(native ? "scrollend" : "scroll", this.scheduleSync, {
            passive: true,
            signal: this.listeners.signal,
        });
        this.scheduleSync();
    }

    disconnect() {
        this.listeners.abort();
        cancelAnimationFrame(this.frame);

        if (this.hasPopoverTarget && this.popoverTarget.matches(":popover-open")) {
            this.popoverTarget.hidePopover();
        }
    }

    close() {
        this.popoverTarget.hidePopover();
    }

    scheduleSync = () => {
        cancelAnimationFrame(this.frame);
        this.frame = requestAnimationFrame(this.sync);
    };

    syncFromTargetCurrent = () => {
        // Chrome only updates :target-current during the rendering step that follows this frame.
        this.frame = requestAnimationFrame(() => {
            for (const link of this.linkTargets) {
                markCurrentLink(link, isTargetCurrent(link));
            }
        });
    };

    syncFromPositions = () => {
        const root = document.documentElement;
        const activeId = findActiveHeadingId(
            readHeadingPositions(this.linkIds, document, getComputedStyle),
            readScrollOffset(root, getComputedStyle),
            isAtBottom(window.scrollY, window.innerHeight, root.scrollHeight),
        );

        if (activeId === this.activeId) {
            return;
        }
        this.activeId = activeId;

        this.linkTargets.forEach((link, index) => {
            const isCurrent = this.linkIds[index] === activeId;

            link.classList.toggle("is-current", isCurrent);
            markCurrentLink(link, isCurrent);
        });
    };
}
