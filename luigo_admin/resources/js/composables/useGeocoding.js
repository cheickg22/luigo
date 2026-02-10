/**
 * Composable for advanced geocoding - Similar to luigo_user app
 * Uses Google Maps JavaScript SDK (no CORS issues)
 */

export function useGeocoding(apiKey = null) {
    
    /**
     * Calculate distance between two coordinates in meters
     */
    const calculateDistance = (lat1, lon1, lat2, lon2) => {
        const R = 6371000;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    };

    /**
     * Check if a string looks like a Plus Code (e.g., "428C+FG6")
     */
    const isPlusCode = (str) => {
        if (!str) return false;
        return /^[A-Z0-9]{4}\+[A-Z0-9]{2,3}$/i.test(str.trim());
    };

    /**
     * Find nearest place using Google Maps PlacesService (JavaScript SDK)
     */
    const findNearestPlaceJS = (latitude, longitude) => {
        return new Promise((resolve) => {
            if (typeof google === 'undefined' || !google.maps || !google.maps.places) {
                resolve(null);
                return;
            }

            try {
                // Create a temporary div for PlacesService (required by Google)
                const tempDiv = document.createElement('div');
                const service = new google.maps.places.PlacesService(tempDiv);
                const location = new google.maps.LatLng(latitude, longitude);

                const request = {
                    location: location,
                    rankBy: google.maps.places.RankBy.DISTANCE,
                    type: 'establishment'
                };

                service.nearbySearch(request, (results, status) => {
                    if (status === google.maps.places.PlacesServiceStatus.OK && results && results.length > 0) {
                        // Find the closest place within 500m
                        for (const place of results) {
                            if (place.name && place.geometry && place.geometry.location) {
                                const placeLat = place.geometry.location.lat();
                                const placeLng = place.geometry.location.lng();
                                const distance = calculateDistance(latitude, longitude, placeLat, placeLng);
                                
                                if (distance <= 500) {
                                    resolve(place.name);
                                    return;
                                }
                            }
                        }
                        // If no place within 500m, return the first one's vicinity
                        if (results[0].vicinity) {
                            const parts = results[0].vicinity.split(',');
                            resolve(parts[0].trim());
                            return;
                        }
                    }
                    resolve(null);
                });
            } catch (e) {
                console.error("Error in findNearestPlaceJS:", e);
                resolve(null);
            }
        });
    };

    /**
     * Advanced reverse geocode using Google Maps Geocoder
     * Parses address components and finds nearest place
     */
    const reverseGeocodeAdvanced = (lat, lng) => {
        return new Promise(async (resolve) => {
            if (typeof google === 'undefined' || !google.maps) {
                resolve({
                    address: 'Unknown location',
                    shortAddress: 'Unknown',
                    components: {}
                });
                return;
            }

            try {
                // Get nearest place in parallel with geocoding
                const nearestPlacePromise = findNearestPlaceJS(lat, lng);

                const geocoder = new google.maps.Geocoder();
                const location = { lat: lat, lng: lng };

                geocoder.geocode({ location: location }, async (results, status) => {
                    const nearestPlace = await nearestPlacePromise;

                    if (status !== "OK" || !results || results.length === 0) {
                        resolve({
                            address: nearestPlace || 'Unknown location',
                            shortAddress: nearestPlace || 'Unknown',
                            components: {}
                        });
                        return;
                    }

                    // Parse address components
                    const components = {
                        locality: '',
                        administrativeAreaLevel1: '',
                        administrativeAreaLevel2: '',
                        country: '',
                        neighborhood: '',
                        sublocality: '',
                        sublocalityLevel1: '',
                        route: '',
                        streetNumber: ''
                    };

                    // Find the best result (prefer neighborhood/sublocality types)
                    let bestResult = results[0];
                    for (const result of results) {
                        const types = result.types || [];
                        if (types.includes("neighborhood") ||
                            types.includes("sublocality") ||
                            types.includes("sublocality_level_1") ||
                            types.includes("route")) {
                            bestResult = result;
                            break;
                        }
                    }

                    const addressComponents = bestResult.address_components || [];

                    for (const component of addressComponents) {
                        const types = component.types || [];
                        const longName = component.long_name;

                        if (types.includes("locality")) {
                            components.locality = longName;
                        } else if (types.includes("administrative_area_level_1")) {
                            components.administrativeAreaLevel1 = longName;
                        } else if (types.includes("administrative_area_level_2")) {
                            components.administrativeAreaLevel2 = longName;
                        } else if (types.includes("country")) {
                            components.country = longName;
                        } else if (types.includes("neighborhood")) {
                            components.neighborhood = longName;
                        } else if (types.includes("sublocality") || types.includes("sublocality_level_1")) {
                            components.sublocalityLevel1 = longName;
                        } else if (types.includes("sublocality_level_2")) {
                            components.sublocality = longName;
                        } else if (types.includes("route")) {
                            components.route = longName;
                        } else if (types.includes("street_number")) {
                            components.streetNumber = longName;
                        }
                    }

                    // Build address parts - prioritize meaningful names over Plus Codes
                    const addressParts = [];

                    // 1. Add nearest place first (if found and not a Plus Code)
                    if (nearestPlace && !isPlusCode(nearestPlace)) {
                        addressParts.push(nearestPlace);
                    }

                    // 2. Add route/street if available
                    if (components.route && !isPlusCode(components.route)) {
                        if (!addressParts.some(p => p.toLowerCase().includes(components.route.toLowerCase()))) {
                            if (components.streetNumber) {
                                addressParts.push(`${components.streetNumber} ${components.route}`);
                            } else {
                                addressParts.push(components.route);
                            }
                        }
                    }

                    // 3. Add neighborhood
                    if (components.neighborhood && !isPlusCode(components.neighborhood)) {
                        if (!addressParts.some(p => p.toLowerCase().includes(components.neighborhood.toLowerCase()))) {
                            addressParts.push(components.neighborhood);
                        }
                    }

                    // 4. Add sublocality
                    if (components.sublocalityLevel1 && !isPlusCode(components.sublocalityLevel1)) {
                        if (!addressParts.some(p => p.toLowerCase().includes(components.sublocalityLevel1.toLowerCase()))) {
                            addressParts.push(components.sublocalityLevel1);
                        }
                    }

                    // 5. Add locality (city)
                    if (components.locality && !isPlusCode(components.locality)) {
                        if (!addressParts.some(p => p.toLowerCase().includes(components.locality.toLowerCase()))) {
                            addressParts.push(components.locality);
                        }
                    }

                    // If we still have no parts, use the formatted address but filter out Plus Codes and country
                    if (addressParts.length === 0) {
                        const formatted = bestResult.formatted_address || '';
                        const parts = formatted.split(',').map(p => p.trim());
                        for (const part of parts) {
                            if (!isPlusCode(part) && 
                                part.toLowerCase() !== components.country.toLowerCase()) {
                                addressParts.push(part);
                            }
                        }
                    }

                    // Final fallback
                    if (addressParts.length === 0) {
                        addressParts.push(components.locality || 'Unknown location');
                    }

                    const fullAddress = addressParts.join(', ');
                    const shortAddress = addressParts[0] || 'Unknown';

                    resolve({
                        address: fullAddress,
                        shortAddress: shortAddress,
                        components: components
                    });
                });
            } catch (e) {
                console.error("Error in reverseGeocodeAdvanced:", e);
                resolve({
                    address: 'Unknown location',
                    shortAddress: 'Unknown',
                    components: {}
                });
            }
        });
    };

    /**
     * Simple reverse geocode (fallback)
     */
    const reverseGeocodeSimple = (position) => {
        return new Promise((resolve, reject) => {
            if (typeof google === 'undefined' || !google.maps) {
                reject('Google Maps not loaded');
                return;
            }

            const geocoder = new google.maps.Geocoder();
            geocoder.geocode({ location: position }, (results, status) => {
                if (status === "OK" && results[0]) {
                    // Filter out Plus Codes from formatted address
                    const formatted = results[0].formatted_address || '';
                    const parts = formatted.split(',').map(p => p.trim());
                    const filteredParts = parts.filter(p => !isPlusCode(p));
                    
                    // Also remove country (last part usually)
                    if (filteredParts.length > 1) {
                        filteredParts.pop();
                    }
                    
                    resolve(filteredParts.join(', ') || formatted);
                } else {
                    reject(status);
                }
            });
        });
    };

    return {
        findNearestPlaceJS,
        reverseGeocodeSimple,
        reverseGeocodeAdvanced,
        calculateDistance,
        isPlusCode
    };
}

export default useGeocoding;
