import React, { useState, useCallback, useRef } from 'react';
import { View, Text, FlatList, TouchableOpacity, StyleSheet, Image, Alert, Modal, TextInput, ScrollView, ActivityIndicator, Dimensions, Linking, Platform, SafeAreaView } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { Ionicons } from '@expo/vector-icons';
import MapView, { Marker, PROVIDER_GOOGLE } from 'react-native-maps'; 
import * as Location from 'expo-location'; 
import api, { IMG_URL } from '../services/api';
import { useFocusEffect } from '@react-navigation/native';

const MARKET_LOCATION = { latitude: 13.7546, longitude: 121.0538 };

const CartScreen = ({ navigation }) => {
    const [cart, setCart] = useState([]);
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(false);
    
    // Modal Management
    const [checkoutVisible, setCheckoutVisible] = useState(false);
    const [mapVisible, setMapVisible] = useState(false); 
    const [mapLoading, setMapLoading] = useState(false);

    // Form Data
    const [fulfillmentType, setFulfillmentType] = useState('delivery'); 
    const [paymentMethod, setPaymentMethod] = useState('Cash on Delivery'); 
    const [deliveryAddress, setDeliveryAddress] = useState('');
    const [customerName, setCustomerName] = useState('');
    const [customerPhone, setCustomerPhone] = useState('');
    
    // Location Data
    const [pinnedLocation, setPinnedLocation] = useState(MARKET_LOCATION);
    const [distanceKm, setDistanceKm] = useState(0);
    const [shippingFee, setShippingFee] = useState(0);

    useFocusEffect(useCallback(() => { loadCart(); fetchUser(); }, []));

    const loadCart = async () => {
        const saved = await AsyncStorage.getItem('bilibili_cart');
        setCart(saved ? JSON.parse(saved) : []);
    };

    const fetchUser = async () => {
        try {
            const res = await api.get('/get_current_user.php');
            if (res.data.success) {
                setUser(res.data.user);
                if (!customerName) setCustomerName(res.data.user.first_name + ' ' + res.data.user.last_name);
                if (!customerPhone) setCustomerPhone(res.data.user.phone);
                if (!deliveryAddress) setDeliveryAddress(res.data.user.address);
            }
        } catch (e) {}
    };

    const updateQuantity = async (id, change) => {
        const newCart = [...cart];
        const index = newCart.findIndex(i => i.productId === id);
        if (index > -1) {
            newCart[index].quantity += change;
            if (newCart[index].quantity <= 0) newCart.splice(index, 1);
            setCart(newCart);
            await AsyncStorage.setItem('bilibili_cart', JSON.stringify(newCart));
        }
    };

    const getTotal = () => cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);

    // --- MAP LOGIC ---
    const openMapPicker = async () => {
        setCheckoutVisible(false);
        setTimeout(async () => {
            setMapVisible(true);
            setMapLoading(true);
            try {
                let { status } = await Location.requestForegroundPermissionsAsync();
                if (status === 'granted') {
                    const location = await Promise.race([
                        Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced }),
                        new Promise((_, reject) => setTimeout(() => reject(new Error('timeout')), 5000))
                    ]);
                    setPinnedLocation({ latitude: location.coords.latitude, longitude: location.coords.longitude });
                }
            } catch (error) { console.log("GPS skipped"); } 
            finally { setMapLoading(false); }
        }, 300);
    };

    const closeMap = () => {
        setMapVisible(false);
        setTimeout(() => setCheckoutVisible(true), 300);
    };

    const confirmLocation = () => {
        const R = 6371; 
        const dLat = (pinnedLocation.latitude - MARKET_LOCATION.latitude) * (Math.PI / 180);
        const dLon = (pinnedLocation.longitude - MARKET_LOCATION.longitude) * (Math.PI / 180);
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(MARKET_LOCATION.latitude * (Math.PI / 180)) * Math.cos(pinnedLocation.latitude * (Math.PI / 180)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        const dist = R * c;

        setDistanceKm(dist);
        const fee = 30 + (Math.ceil(dist) * 10); 
        setShippingFee(fee);
        setDeliveryAddress(`Pinned Location (${dist.toFixed(1)}km away)`);
        closeMap();
    };

    const getFinalShippingFee = () => fulfillmentType === 'delivery' ? shippingFee : 0;
    const getGrandTotal = () => getTotal() + getFinalShippingFee();

    const handlePlaceOrder = async () => {
        if (!deliveryAddress || !customerPhone) return Alert.alert("Missing Info", "Please provide address and phone.");
        
        const submit = async () => {
            setLoading(true);
            const formData = new FormData();
            formData.append('cartItems', JSON.stringify(cart));
            formData.append('shippingAddress', deliveryAddress);
            formData.append('customerName', customerName);
            formData.append('customerPhone', customerPhone);
            formData.append('paymentMethod', paymentMethod);
            formData.append('fulfillmentType', fulfillmentType);
            formData.append('shippingFee', getFinalShippingFee());
            formData.append('distance', distanceKm.toFixed(2));
            formData.append('latitude', pinnedLocation.latitude);
            formData.append('longitude', pinnedLocation.longitude);

            try {
                const res = await api.post('/place_order.php', formData);
                if (res.data.success) {
                    Alert.alert("Success", "Order Placed Successfully!");
                    setCart([]);
                    await AsyncStorage.setItem('bilibili_cart', '[]'); 
                    setCheckoutVisible(false);
                    navigation.goBack(); 
                } else { Alert.alert("Error", res.data.message); }
            } catch (e) { Alert.alert("Error", "Network Error."); } 
            finally { setLoading(false); }
        };

        if (paymentMethod === 'GCash') {
            Alert.alert("Redirecting to GCash", "Complete payment on the GCash app/site.", [
                { text: "Cancel", style: "cancel" },
                { text: "Pay Now", onPress: async () => { await Linking.openURL('https://m.gcash.com/pw/login'); submit(); }}
            ]);
        } else {
            submit();
        }
    };

    // --- NEW PREMIUM CART ITEM STYLE ---
    const renderItem = ({ item }) => (
        <View style={styles.itemContainer}>
            <Image source={{ uri: item.productImage ? `${IMG_URL}/${item.productImage}` : 'https://via.placeholder.com/100' }} style={styles.itemImage} />
            
            <View style={styles.itemContent}>
                <View>
                    <Text style={styles.itemTitle} numberOfLines={1}>{item.productName}</Text>
                    <Text style={styles.itemVendor}>Vendor #{item.vendorId}</Text>
                    <Text style={styles.itemPrice}>₱{item.price.toFixed(2)}</Text>
                </View>
                
                <View style={styles.qtyWrapper}>
                    <TouchableOpacity onPress={() => updateQuantity(item.productId, -1)} style={styles.qtyButton}>
                        <Ionicons name={item.quantity === 1 ? "trash-outline" : "remove"} size={16} color={item.quantity === 1 ? "#FF5252" : "#333"} />
                    </TouchableOpacity>
                    <Text style={styles.qtyNumber}>{item.quantity}</Text>
                    <TouchableOpacity onPress={() => updateQuantity(item.productId, 1)} style={styles.qtyButton}>
                        <Ionicons name="add" size={16} color="#333" />
                    </TouchableOpacity>
                </View>
            </View>
        </View>
    );

    const renderPaymentOption = (label, icon, color) => {
        const isSelected = paymentMethod === label;
        return (
            <TouchableOpacity style={[styles.paymentRow, isSelected && styles.paymentRowSelected]} onPress={() => setPaymentMethod(label)}>
                <View style={{flexDirection:'row', alignItems:'center'}}>
                    <View style={[styles.iconContainer, {backgroundColor: isSelected ? color : '#F5F5F5'}]}>
                        <Ionicons name={icon} size={20} color={isSelected ? '#FFF' : '#888'} />
                    </View>
                    <Text style={[styles.paymentText, isSelected && {color: '#333', fontWeight:'bold'}]}>{label}</Text>
                </View>
                <View style={styles.radioOuter}>
                    {isSelected && <View style={[styles.radioInner, {backgroundColor: color}]} />}
                </View>
            </TouchableOpacity>
        );
    };

    return (
        <View style={styles.container}>
            {cart.length === 0 ? (
                <View style={styles.emptyContainer}><Ionicons name="cart-outline" size={80} color="#CCC" /><Text style={styles.emptyText}>Your cart is empty</Text><TouchableOpacity style={styles.shopNowBtn} onPress={() => navigation.goBack()}><Text style={styles.shopNowText}>Shop Now</Text></TouchableOpacity></View>
            ) : (
                <>
                    <FlatList 
                        data={cart} 
                        renderItem={renderItem} 
                        keyExtractor={i => i.productId.toString()} 
                        contentContainerStyle={{ paddingBottom: 100 }} // Extra padding for footer
                        showsVerticalScrollIndicator={false}
                    />
                    <View style={styles.footer}>
                        <View style={styles.row}><Text style={styles.label}>Subtotal:</Text><Text style={styles.value}>₱{getTotal().toFixed(2)}</Text></View>
                        <TouchableOpacity style={styles.checkoutBtn} onPress={() => setCheckoutVisible(true)}>
                            <Text style={styles.checkoutText}>PROCEED TO CHECKOUT</Text>
                        </TouchableOpacity>
                    </View>
                </>
            )}

            {/* CHECKOUT MODAL */}
            <Modal visible={checkoutVisible} animationType="slide" transparent={false}>
                <SafeAreaView style={{flex: 1, backgroundColor: '#FAFAFA'}}>
                    <View style={styles.modalHeaderRow}>
                        <Text style={styles.modalHeader}>Checkout</Text>
                        <TouchableOpacity onPress={() => setCheckoutVisible(false)} style={styles.closeBtn}>
                            <Ionicons name="close" size={24} color="#333" />
                        </TouchableOpacity>
                    </View>

                    <ScrollView style={{flex:1, paddingHorizontal: 20}} showsVerticalScrollIndicator={false}>
                        
                        <View style={styles.toggleRow}>
                            <TouchableOpacity style={[styles.toggleBtn, fulfillmentType === 'delivery' && styles.toggleBtnActive]} onPress={() => setFulfillmentType('delivery')}><Text style={[styles.toggleText, fulfillmentType === 'delivery' && styles.toggleTextActive]}>Delivery</Text></TouchableOpacity>
                            <TouchableOpacity style={[styles.toggleBtn, fulfillmentType === 'pickup' && styles.toggleBtnActive]} onPress={() => setFulfillmentType('pickup')}><Text style={[styles.toggleText, fulfillmentType === 'pickup' && styles.toggleTextActive]}>Pickup</Text></TouchableOpacity>
                        </View>

                        <View style={styles.section}>
                            <Text style={styles.sectionHeader}>Contact Details</Text>
                            <TextInput style={styles.input} placeholder="Full Name" value={customerName} onChangeText={setCustomerName} />
                            <TextInput style={styles.input} placeholder="Phone Number" value={customerPhone} onChangeText={setCustomerPhone} keyboardType="phone-pad" />
                        </View>

                        {fulfillmentType === 'delivery' && (
                            <View style={styles.section}>
                                <Text style={styles.sectionHeader}>Delivery Address</Text>
                                <TouchableOpacity style={styles.mapBtn} onPress={openMapPicker} disabled={mapLoading}>
                                    {mapLoading ? <ActivityIndicator color="#FFF" /> : <><Ionicons name="map" size={18} color="#FFF" style={{marginRight:8}} /><Text style={styles.mapBtnText}>Pin Location on Map</Text></>}
                                </TouchableOpacity>
                                <TextInput style={[styles.input, {height: 80, textAlignVertical:'top'}]} multiline placeholder="House No., Street, Barangay..." value={deliveryAddress} onChangeText={setDeliveryAddress} />
                                {distanceKm > 0 && <Text style={styles.distanceText}>Distance: {distanceKm.toFixed(2)} km (Fee: ₱{shippingFee})</Text>}
                            </View>
                        )}

                        <View style={styles.section}>
                            <Text style={styles.sectionHeader}>Payment Method</Text>
                            {renderPaymentOption('Cash on Delivery', 'cash-outline', '#4CAF50')}
                            {renderPaymentOption('GCash', 'wallet-outline', '#007BFF')}
                        </View>

                        <View style={styles.summaryCard}>
                            <View style={styles.summaryRow}><Text style={styles.summaryLabel}>Subtotal</Text><Text style={styles.summaryValue}>₱{getTotal().toFixed(2)}</Text></View>
                            <View style={styles.summaryRow}><Text style={styles.summaryLabel}>Shipping Fee</Text><Text style={styles.summaryValue}>₱{getFinalShippingFee().toFixed(2)}</Text></View>
                            <View style={styles.divider} />
                            <View style={styles.summaryRow}><Text style={styles.totalLabel}>Grand Total</Text><Text style={styles.totalValue}>₱{getGrandTotal().toFixed(2)}</Text></View>
                        </View>

                        <View style={{height: 100}} /> 
                    </ScrollView>

                    <View style={styles.modalFooter}>
                        <TouchableOpacity style={styles.placeOrderBtn} onPress={handlePlaceOrder} disabled={loading}>
                            {loading ? <ActivityIndicator color="#FFF" /> : <Text style={styles.placeOrderText}>PLACE ORDER</Text>}
                        </TouchableOpacity>
                    </View>
                </SafeAreaView>
            </Modal>

            {/* MAP MODAL */}
            <Modal visible={mapVisible} animationType="slide" onRequestClose={closeMap}>
                <View style={styles.mapContainer}>
                    <MapView
                        provider={PROVIDER_GOOGLE}
                        style={styles.map}
                        initialRegion={{
                            latitude: MARKET_LOCATION.latitude,
                            longitude: MARKET_LOCATION.longitude,
                            latitudeDelta: 0.01,
                            longitudeDelta: 0.01,
                        }}
                    >
                        <Marker draggable coordinate={pinnedLocation} onDragEnd={(e) => setPinnedLocation(e.nativeEvent.coordinate)} title="My Location" pinColor="red" />
                        <Marker coordinate={MARKET_LOCATION} pinColor="blue" title="Batangas Public Market" />
                    </MapView>
                    <View style={styles.mapOverlay}>
                        <Text style={styles.mapInstruction}>Drag the red pin to your location.</Text>
                        <View style={{flexDirection:'row', gap:10}}>
                            <TouchableOpacity style={[styles.cancelMapBtn, {flex:1}]} onPress={closeMap}><Text style={styles.cancelText}>Cancel</Text></TouchableOpacity>
                            <TouchableOpacity style={[styles.confirmLocationBtn, {flex:2}]} onPress={confirmLocation}><Text style={styles.confirmLocationText}>Confirm Location</Text></TouchableOpacity>
                        </View>
                    </View>
                </View>
            </Modal>
        </View>
    );
};

const styles = StyleSheet.create({
    container: { flex: 1, backgroundColor: '#F5F5F5', padding: 15 },
    
    // --- PREMIUM CART ITEM ---
    itemContainer: { flexDirection: 'row', backgroundColor: '#FFF', borderRadius: 15, padding: 25, marginBottom: 12, shadowColor: "#000", shadowOffset: { width: 0, height: 2 }, shadowOpacity: 0.05, shadowRadius: 10, elevation: 2 },
    itemImage: { width: 70, height: 70, borderRadius: 10, backgroundColor: '#F0F0F0' },
    itemContent: { flex: 1, marginLeft: 15, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
    itemTitle: { fontSize: 16, fontWeight: '700', color: '#333', marginBottom: 2 },
    itemVendor: { fontSize: 11, color: '#999', marginBottom: 4 },
    itemPrice: { fontSize: 15, fontWeight: 'bold', color: '#76944C' },
    
    qtyWrapper: { flexDirection: 'row', alignItems: 'center', backgroundColor: '#F9F9F9', borderRadius: 25, borderWidth: 1, borderColor: '#EEE' },
    qtyButton: { width: 32, height: 32, justifyContent: 'center', alignItems: 'center', borderRadius: 16, backgroundColor: '#FFF', elevation: 1 },
    qtyNumber: { fontSize: 14, fontWeight: 'bold', marginHorizontal: 12, color: '#333' },

    // --- FOOTER ---
    footer: { position: 'fixed', bottom: 0, left: 0, right: 0, backgroundColor: '#FFF', padding: 20, borderTopLeftRadius: 20, borderTopRightRadius: 20, shadowColor: "#000", shadowOffset: { width: 0, height: -3 }, shadowOpacity: 0.1, shadowRadius: 5, elevation: 10 },
    row: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 15 },
    label: { fontSize: 16, color: '#666' },
    value: { fontSize: 20, fontWeight: 'bold', color: '#333' },
    checkoutBtn: { backgroundColor: '#76944C', padding: 16, borderRadius: 12, alignItems: 'center', shadowColor: "#76944C", shadowOffset: {width:0, height:4}, shadowOpacity:0.3, shadowRadius:5, elevation:5 },
    checkoutText: { color: '#FFF', fontWeight: 'bold', fontSize: 16, letterSpacing: 1 },

    // --- CHECKOUT MODAL ---
    modalHeaderRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', padding: 20, borderBottomWidth: 1, borderBottomColor: '#EEE', backgroundColor:'#FFF' },
    modalHeader: { fontSize: 22, fontWeight: 'bold', color: '#333' },
    closeBtn: { padding: 5 },
    
    section: { marginBottom: 20 },
    sectionHeader: { fontSize: 13, fontWeight: '700', color: '#999', marginBottom: 10, textTransform:'uppercase', letterSpacing: 0.5 },
    
    toggleRow: { flexDirection: 'row', backgroundColor: '#EEE', borderRadius: 10, padding: 4, marginBottom: 20 },
    toggleBtn: { flex: 1, paddingVertical: 10, alignItems: 'center', borderRadius: 8 },
    toggleBtnActive: { backgroundColor: '#FFF', elevation: 2 },
    toggleText: { color: '#666', fontWeight: '600' },
    toggleTextActive: { color: '#76944C', fontWeight: 'bold' },

    input: { backgroundColor: '#FFF', borderWidth: 1, borderColor: '#E0E0E0', padding: 14, borderRadius: 10, marginBottom: 12, fontSize: 15, color: '#333' },
    
    // MAP BUTTON (BLUE)
    mapBtn: { flexDirection: 'row', backgroundColor: '#2196F3', padding: 14, borderRadius: 10, alignItems: 'center', justifyContent: 'center', marginBottom: 12 },
    mapBtnText: { color: '#FFF', fontWeight: 'bold', fontSize: 15 },
    distanceText: { color: '#76944C', fontSize: 12, fontStyle: 'italic', textAlign:'right' },

    // PAYMENT STYLE
    paymentRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', padding: 15, backgroundColor: '#FFF', borderWidth: 1, borderColor: '#EEE', borderRadius: 12, marginBottom: 10 },
    paymentRowSelected: { borderColor: '#4CAF50', backgroundColor: '#F1F8E9' },
    iconContainer: { width: 36, height: 36, borderRadius: 18, justifyContent:'center', alignItems:'center', marginRight: 12 },
    paymentText: { fontSize: 15, color: '#555' },
    radioOuter: { width: 20, height: 20, borderRadius: 10, borderWidth: 2, borderColor: '#CCC', justifyContent:'center', alignItems:'center' },
    radioInner: { width: 10, height: 10, borderRadius: 5 },

    // SUMMARY
    summaryCard: { backgroundColor: '#F9F9F9', padding: 20, borderRadius: 12, borderWidth: 1, borderColor: '#EEE' },
    summaryRow: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 8 },
    summaryLabel: { color: '#666', fontSize: 14 },
    summaryValue: { color: '#333', fontSize: 14, fontWeight: '600' },
    divider: { height: 1, backgroundColor: '#DDD', marginVertical: 12 },
    totalLabel: { fontSize: 16, fontWeight: 'bold', color: '#333' },
    totalValue: { fontSize: 18, fontWeight: 'bold', color: '#76944C' },

    modalFooter: { padding: 20, backgroundColor: '#FFF', borderTopWidth: 1, borderTopColor: '#EEE' },
    placeOrderBtn: { backgroundColor: '#76944C', padding: 16, borderRadius: 12, alignItems: 'center' },
    placeOrderText: { color: '#FFF', fontWeight: 'bold', fontSize: 16, letterSpacing: 1 },

    // MAP OVERLAY
    mapContainer: { flex: 1, backgroundColor: '#FFF' },
    map: { width: '100%', height: '100%' },
    mapOverlay: { position: 'absolute', bottom: 30, left: 20, right: 20, backgroundColor: 'white', padding: 20, borderRadius: 15, elevation: 5 },
    mapInstruction: { marginBottom: 15, color: '#555', textAlign:'center', fontWeight:'bold' },
    confirmLocationBtn: { flex:2, backgroundColor: '#76944C', padding: 12, borderRadius: 10, alignItems: 'center' },
    confirmLocationText: { color: 'white', fontWeight: 'bold' },
    cancelMapBtn: { flex:1, backgroundColor: '#EEE', padding: 12, borderRadius: 10, alignItems: 'center' },
    cancelText: { color: '#333', fontWeight: 'bold' },
    
    // EMPTY STATE
    emptyContainer: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: '#FFF' },
    emptyText: { fontSize: 18, color: '#999', marginVertical: 20 },
    shopNowBtn: { backgroundColor: '#76944C', paddingHorizontal: 30, paddingVertical: 12, borderRadius: 25 },
    shopNowText: { color: '#FFF', fontWeight: 'bold' }
});

export default CartScreen;