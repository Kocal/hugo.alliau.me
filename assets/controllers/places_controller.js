import { Controller } from "@hotwired/stimulus";
import "../leaflet_global.js";
import { MarkerClusterGroup } from "leaflet.markercluster";
import "leaflet.markercluster/dist/MarkerCluster.css";
import { filterPlaces } from "../places/filter_places.js";
import { formatMapViewHash, parseMapViewHash, toMapViewState } from "../places/map_view_state.js";
import { markerIconHtml } from "../places/marker_icon.js";
import { minZoomFillingHeight } from "../places/min_zoom.js";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["map", "mapTemplate", "country", "category"];
    static classes = ["cluster"];

    connect() {
        this.places = [];
        // The map controller is lazy-loaded too: adding its element here ensures it never starts before the listeners below
        this.element.append(this.mapTemplateTarget.content.cloneNode(true));
        this.mapTarget.addEventListener("ux:map:pre-connect", this._onMapPreConnect);
        this.mapTarget.addEventListener("ux:map:connect", this._onMapConnect);
        this.mapTarget.addEventListener("ux:map:marker:before-create", this._onMarkerBeforeCreate);
        this.mapTarget.addEventListener("ux:map:marker:after-create", this._onMarkerAfterCreate);
    }

    disconnect() {
        this.mapTarget.removeEventListener("ux:map:pre-connect", this._onMapPreConnect);
        this.mapTarget.removeEventListener("ux:map:connect", this._onMapConnect);
        this.mapTarget.removeEventListener(
            "ux:map:marker:before-create",
            this._onMarkerBeforeCreate,
        );
        this.mapTarget.removeEventListener("ux:map:marker:after-create", this._onMarkerAfterCreate);
        this.mapTarget.remove();
    }

    _onMapPreConnect = (event) => {
        const { L } = event.detail;

        const view = parseMapViewHash(window.location.hash);

        if (view) {
            event.detail.zoom = view.zoom;
            event.detail.center = L.latLng(view.center[0], view.center[1]);
        } else {
            // Hacky, but allows to fit bounds to markers on initial load.
            // JavaScript side, because the page is behind HTTP cache
            this.mapTarget.setAttribute(
                "data-symfony--ux-leaflet-map--map-fit-bounds-to-markers-value",
                "true",
            );
        }

        event.detail.minZoom = minZoomFillingHeight(this.mapTarget.clientHeight);
        event.detail.bridgeOptions = {};
    };

    _onMapConnect = (event) => {
        const { map, L } = event.detail;
        this.map = map;
        this.L = L;

        map.on("resize", () => map.setMinZoom(minZoomFillingHeight(map.getSize().y)));

        this.clusters = new MarkerClusterGroup({
            showCoverageOnHover: false,
            iconCreateFunction: (cluster) =>
                L.divIcon({
                    html: `<div class="${this.clusterClasses.join(" ")}">${cluster.getChildCount()}</div>`,
                    iconSize: [36, 36],
                    className: "",
                }),
        });
        this.places.forEach(({ marker }) => marker.remove());
        this._showPlaces(filterPlaces(this.places, { category: this.categoryTarget.value }));
        map.addLayer(this.clusters);

        const updateState = () => {
            const state = toMapViewState(map.getZoom(), map.getCenter());

            window.history.replaceState(state, "", formatMapViewHash(state));
        };

        // Event "load" does not work here, so we use a timeout as a workaround
        setTimeout(() => {
            map.addEventListener("zoom", () => updateState());
            map.addEventListener("move", () => updateState());
        }, 1000);
    };

    _onMarkerBeforeCreate(event) {
        const { L, definition } = event.detail;

        definition.bridgeOptions = {
            icon: L.divIcon({
                html: markerIconHtml(definition.extra.icon_mask_uri),
                iconSize: [25, 41],
                iconAnchor: [12.5, 41],
                popupAnchor: [0, -41],
                className: "",
            }),
        };
    }

    _onMarkerAfterCreate = (event) => {
        const { marker, definition } = event.detail;
        const { country, category } = definition.extra;

        this.places.push({ marker, country, category });
    };

    onCountryChange() {
        if (!this.map) return;

        this._fitSelection();
    }

    onCategoryChange() {
        if (!this.map) return;

        const matching = filterPlaces(this.places, { category: this.categoryTarget.value });
        this._showPlaces(matching);

        const view = this.map.getBounds();
        if (!matching.some(({ marker }) => view.contains(marker.getLatLng()))) {
            this._fitSelection();
        }
    }

    _showPlaces(places) {
        this.clusters.clearLayers();
        this.clusters.addLayers(places.map(({ marker }) => marker));
    }

    _fitSelection() {
        const country = this.countryTarget.value;
        const category = this.categoryTarget.value;
        const matching = filterPlaces(this.places, { country, category });
        const places = matching.length > 0 ? matching : filterPlaces(this.places, { country });

        if (places.length === 0) return;

        const bounds = this.L.latLngBounds(places.map(({ marker }) => marker.getLatLng()));
        this.map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
    }
}
