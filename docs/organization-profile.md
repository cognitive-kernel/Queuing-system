# Public organization profile

Apply migrations 001 and 002 to existing databases before deployment. Fresh installs use schema.sql. All profile fields are optional and public. Coordinates use WGS84 decimal degrees, both or neither. Map and directions links open OpenStreetMap and Google Maps externally; an optional click-to-load interactive OpenStreetMap iframe is available; no API key or automatic location tracking. Each organization has an independent profile. Parent managers retain existing scoped permissions.

The embedded map supports pan and zoom. Coordinates are edited manually; clicking the embedded map does not change saved coordinates. External map availability is not required for booking.

Managers can select coordinates on the optional tile-based map using click, directional controls and zoom. Manual numeric inputs remain available. Tiles are requested only after explicit activation. Default center is Tehran when no coordinates are saved. Public production deployments must review OpenStreetMap tile usage policy and provision an appropriate tile service for their traffic.
