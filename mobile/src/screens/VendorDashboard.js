import React, { useEffect, useState, useCallback } from 'react';
import { View, Text, StyleSheet, FlatList, TouchableOpacity, Image, Modal, TextInput, Alert, ScrollView, ActivityIndicator, ImageBackground, RefreshControl } from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { Ionicons } from '@expo/vector-icons';
import api, { IMG_URL } from '../services/api';
import { useFocusEffect } from '@react-navigation/native';

const VendorDashboard = ({ navigation }) => {
    // State
    const [user, setUser] = useState(null);
    const [activeTab, setActiveTab] = useState('orders'); 
    const [orders, setOrders] = useState([]);
    const [products, setProducts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [refreshing, setRefreshing] = useState(false);
    const [isShopOpen, setIsShopOpen] = useState(false);
    const [stats, setStats] = useState({ rating: '0.0', reviewCount: 0, todaysSales: 0, orderCount: 0 });

    // Modals
    const [modalVisible, setModalVisible] = useState(false); 
    const [profileModalVisible, setProfileModalVisible] = useState(false);
    const [orderModalVisible, setOrderModalVisible] = useState(false); 
    const [helpModalVisible, setHelpModalVisible] = useState(false);
    const [selectedOrder, setSelectedOrder] = useState(null); 

    // Forms
    const [editMode, setEditMode] = useState(false);
    const [prodId, setProdId] = useState(null);
    const [prodName, setProdName] = useState('');
    const [prodDesc, setProdDesc] = useState('');
    const [prodPrice, setProdPrice] = useState('');
    const [prodStock, setProdStock] = useState('');
    const [prodCategory, setProdCategory] = useState('Meat & Poultry');
    const [prodImage, setProdImage] = useState(null);

    const [isProfileEditing, setIsProfileEditing] = useState(false);
    const [editFirstName, setEditFirstName] = useState('');
    const [editLastName, setEditLastName] = useState('');
    const [editPhone, setEditPhone] = useState('');
    const [editAddress, setEditAddress] = useState('');
    const [editPassword, setEditPassword] = useState('');
    const [editProfileImage, setEditProfileImage] = useState(null);

    const categories = ['Meat & Poultry', 'Fish & Seafood', 'Vegetables', 'Fruits', 'Rice & Grains', 'Eggs & Dairy', 'Spices & Condiments', 'Dried Goods', 'Snacks & Kakanin', 'Home Essentials'];

    useFocusEffect(useCallback(() => { loadDashboardData(); }, []));

    const loadDashboardData = async () => {
        setLoading(true);
        await Promise.all([fetchProfile(), fetchOrders(), fetchProducts()]);
        setLoading(false);
        setRefreshing(false);
    };

    const onRefresh = () => { setRefreshing(true); loadDashboardData(); };

    const fetchProfile = async () => {
        try {
            const res = await api.get('/get_current_user.php');
            if (res.data.success) {
                setUser(res.data.user);
                setIsShopOpen(res.data.user.is_open === 'yes');
                setEditFirstName(res.data.user.first_name);
                setEditLastName(res.data.user.last_name);
                setEditPhone(res.data.user.phone);
                setEditAddress(res.data.user.address);
            }
        } catch (e) {}
    };

    const fetchOrders = async () => {
        try {
            const res = await api.get('/get_vendor_orders.php');
            if (res.data.success) {
                setOrders(res.data.orders);
                const sales = res.data.orders.filter(o => o.status === 'completed').reduce((sum, order) => sum + order.items.reduce((s, i) => s + parseFloat(i.price), 0), 0);
                setStats(prev => ({ ...prev, todaysSales: sales, orderCount: res.data.orders.length }));
            }
        } catch (e) {}
    };

    const fetchProducts = async () => {
        try {
            const res = await api.get('/get_vendor_products.php');
            if (res.data.success) setProducts(res.data.products);
        } catch (e) {}
    };

    const activeOrders = orders.filter(o => ['pending', 'processing', 'ready'].includes(o.status));
    const pastOrders = orders.filter(o => ['completed', 'cancelled', 'rejected', 'delivered'].includes(o.status));

    const toggleShopStatus = async (status) => {
        setIsShopOpen(status === 'yes');
        const formData = new FormData(); formData.append('status', status);
        await api.post('/update_vendor_status.php', formData);
    };

    const updateOrderStatus = async (orderId, newStatus) => {
        const formData = new FormData(); formData.append('order_id', orderId); formData.append('status', newStatus);
        const res = await api.post('/update_order_status.php', formData);
        if (res.data.success) { setOrderModalVisible(false); fetchOrders(); }
    };

    const openOrderDetails = (order) => { setSelectedOrder(order); setOrderModalVisible(true); };
    
    const openModal = (product = null) => { 
        if(product) { 
            setEditMode(true); 
            setProdId(product.product_id); 
            setProdName(product.product_name); 
            setProdDesc(product.description); 
            setProdPrice(String(product.price)); 
            setProdStock(String(product.current_stock)); 
            setProdCategory(product.category); 
            setProdImage(product.product_image ? `${IMG_URL}/${product.product_image}` : null); 
        } else { 
            setEditMode(false); setProdName(''); setProdDesc(''); setProdPrice(''); setProdStock(''); setProdImage(null); 
        }
        setModalVisible(true); 
    };

    const deleteProduct = (id) => { Alert.alert("Delete", "Sure?", [{ text: "Cancel" }, { text: "Delete", onPress: async () => { const fd = new FormData(); fd.append('product_id', id); await api.post('/delete_product.php', fd); fetchProducts(); }}]); };
    const pickImage = async () => { let result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ImagePicker.MediaTypeOptions.Images, allowsEditing: true, aspect: [1, 1], quality: 0.5 }); if (!result.canceled) setProdImage(result.assets[0].uri); };
    const saveProduct = async () => { 
        const formData = new FormData();
        formData.append('productName', prodName); formData.append('description', prodDesc); formData.append('price', prodPrice); formData.append('stock', prodStock); formData.append('category', prodCategory);
        if (prodImage && !prodImage.includes('http')) {
            let filename = prodImage.split('/').pop(); let match = /\.(\w+)$/.exec(filename); let type = match ? `image/${match[1]}` : `image`;
            formData.append('productImage', { uri: prodImage, name: filename, type });
        }
        if(editMode) formData.append('product_id', prodId);
        const url = editMode ? '/update_product.php' : '/add_product.php';
        await api.post(url, formData);
        setModalVisible(false); fetchProducts();
    };

    const pickProfileImage = async () => { if (!isProfileEditing) return; let result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ImagePicker.MediaTypeOptions.Images, allowsEditing: true, aspect: [1, 1], quality: 0.5 }); if (!result.canceled) setEditProfileImage(result.assets[0].uri); };
    const saveProfile = async () => { 
        const formData = new FormData(); formData.append('first_name', editFirstName); formData.append('last_name', editLastName); formData.append('phone', editPhone); formData.append('address', editAddress);
        if (editProfileImage && !editProfileImage.includes('http')) { let filename = editProfileImage.split('/').pop(); let type = `image/${filename.split('.').pop()}`; formData.append('profile_image', { uri: editProfileImage, name: filename, type }); }
        await api.post('/update_profile.php', formData); setIsProfileEditing(false); fetchProfile();
    };
    const handleLogout = () => { Alert.alert("Logout", "Sure?", [{ text: "Cancel" }, { text: "Logout", onPress: () => navigation.replace('Login') }]); };

    const renderOrder = ({ item }) => (
        <TouchableOpacity style={styles.card} onPress={() => openOrderDetails(item)}>
            <View style={styles.rowBetween}><Text style={styles.orderId}>#{item.order_id}</Text><Text style={styles.statusBadge}>{item.status}</Text></View>
            <Text>{item.customer}</Text>
            <Text style={{fontSize:12, color:'#666'}}>{item.items.length} Items • ₱{item.items.reduce((s,i)=>s+parseFloat(i.price),0).toFixed(2)}</Text>
        </TouchableOpacity>
    );

    const renderProduct = ({ item }) => (
        <View style={styles.prodCard}>
            <Image source={{ uri: item.product_image ? `${IMG_URL}/${item.product_image}` : 'https://via.placeholder.com/100' }} style={styles.prodImg} />
            <View style={{flex:1, paddingHorizontal:10}}><Text style={styles.prodName}>{item.product_name}</Text><Text style={{color:'#76944C'}}>Stock: {item.current_stock} | ₱{item.price}</Text></View>
            <View style={{flexDirection:'row', gap:15}}><TouchableOpacity onPress={() => openModal(item)}><Ionicons name="create-outline" size={24} color="#2196F3" /></TouchableOpacity><TouchableOpacity onPress={() => deleteProduct(item.product_id)}><Ionicons name="trash-outline" size={24} color="#F44336" /></TouchableOpacity></View>
        </View>
    );

    return (
        <ImageBackground source={{ uri: `${IMG_URL}/pics/bg.png` }} style={styles.background} resizeMode="cover">
            <View style={styles.header}>
                <View style={styles.headerRow}>
                    <Image source={{ uri: `${IMG_URL}/pics/headerlogo.png` }} style={{ width: 180, height: 60, resizeMode:'contain' }} />
                    <View style={{flex:1}}/>
                    <TouchableOpacity style={styles.userPill} onPress={() => setProfileModalVisible(true)}>
                        {user && user.profile_image ? <Image source={{ uri: `${IMG_URL}/${user.profile_image}` }} style={styles.avatarImg} /> : <Ionicons name="person-circle" size={30} color="#FFF" style={{marginRight:5}} />}
                        <Text style={styles.userPillText}>{user ? user.first_name : 'Vendor'}</Text>
                    </TouchableOpacity>
                </View>
                <View style={styles.storeNameContainer}><Ionicons name="storefront" size={18} color="#385E1E" style={{marginRight: 5}} /><Text style={styles.headerStoreName}>{user?.stall_name || user?.business_name || 'My Store'}</Text></View>
            </View>

            <ScrollView contentContainerStyle={styles.scrollContent} refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}>
                <View style={styles.widgetsContainer}>
                    <View style={styles.widgetCard}><Text style={styles.widgetTitle}>RATING</Text><Text style={styles.ratingText}>⭐ {stats.rating}</Text></View>
                    <View style={styles.widgetCard}>
                        <TouchableOpacity style={[styles.statusBtn, isShopOpen ? styles.btnOpenActive : styles.btnOpen]} onPress={() => toggleShopStatus('yes')}>
                            <Text style={isShopOpen ? styles.textWhite : styles.textYellow}>OPEN</Text>
                        </TouchableOpacity>
                        <View style={{height:5}}/>
                        <TouchableOpacity style={[styles.statusBtn, !isShopOpen ? styles.btnCloseActive : styles.btnClose]} onPress={() => toggleShopStatus('no')}>
                            <Text style={!isShopOpen ? styles.textWhite : styles.textGray}>CLOSE</Text>
                        </TouchableOpacity>
                    </View>
                    <View style={[styles.widgetCard, {borderColor: '#AB47BC', borderWidth: 2}]}><Text style={[styles.widgetTitle, {color:'#2E7D32'}]}>SALES</Text><Text style={styles.salesTotal}>₱{parseFloat(stats.todaysSales || 0).toFixed(0)}</Text></View>
                </View>

                <View style={styles.tabs}>
                    <TouchableOpacity style={[styles.tab, activeTab === 'orders' && styles.activeTab]} onPress={() => setActiveTab('orders')}><Text style={[styles.tabText, activeTab === 'orders' && styles.activeTabText]}>Active</Text></TouchableOpacity>
                    <TouchableOpacity style={[styles.tab, activeTab === 'history' && styles.activeTab]} onPress={() => setActiveTab('history')}><Text style={[styles.tabText, activeTab === 'history' && styles.activeTabText]}>History</Text></TouchableOpacity>
                    <TouchableOpacity style={[styles.tab, activeTab === 'products' && styles.activeTab]} onPress={() => setActiveTab('products')}><Text style={[styles.tabText, activeTab === 'products' && styles.activeTabText]}>Inventory</Text></TouchableOpacity>
                </View>

                <View style={styles.mainPanel}>
                    {loading ? <ActivityIndicator size="large" color="#76944C" /> : (
                        <>
                            {activeTab === 'orders' && (!isShopOpen ? <Text style={styles.empty}>Shop Closed</Text> : <FlatList data={activeOrders} renderItem={renderOrder} keyExtractor={i => i.order_id.toString()} scrollEnabled={false} ListEmptyComponent={<Text style={styles.empty}>No active orders.</Text>} />)}
                            {activeTab === 'history' && <FlatList data={pastOrders} renderItem={renderOrder} keyExtractor={i => i.order_id.toString()} scrollEnabled={false} ListEmptyComponent={<Text style={styles.empty}>No past orders.</Text>} />}
                            {activeTab === 'products' && <View><FlatList data={products} renderItem={renderProduct} keyExtractor={i => i.product_id.toString()} scrollEnabled={false} /><TouchableOpacity style={styles.fab} onPress={() => openModal()}><Ionicons name="add" size={30} color="#FFF" /></TouchableOpacity></View>}
                        </>
                    )}
                </View>
            </ScrollView>

            {/* PROFILE MODAL */}
            <Modal animationType="fade" transparent={true} visible={profileModalVisible} onRequestClose={() => setProfileModalVisible(false)}>
                <View style={styles.modalOverlay}>
                    <View style={styles.profileCardNew}>
                        <View style={styles.profileHeaderBg} />
                        <TouchableOpacity onPress={pickProfileImage} disabled={!isProfileEditing} style={styles.profileAvatarContainer}>
                            <Image source={{ uri: editProfileImage ? editProfileImage : (user?.profile_image ? `${IMG_URL}/${user.profile_image}` : 'https://via.placeholder.com/100') }} style={styles.profileAvatarNew} />
                        </TouchableOpacity>
                        <View style={styles.profileBody}>
                            <View style={styles.profileRowBetween}><Text style={styles.profileTitleNew}>Vendor Profile</Text><TouchableOpacity onPress={() => setIsProfileEditing(!isProfileEditing)}><Text style={{color:'#76944C', fontWeight:'bold'}}>{isProfileEditing ? 'Cancel' : 'Edit'}</Text></TouchableOpacity></View>
                            {isProfileEditing ? (
                                <ScrollView style={{maxHeight: 300}}>
                                    <Text style={styles.inputLabel}>First Name</Text><TextInput style={styles.inputNew} value={editFirstName} onChangeText={setEditFirstName} placeholder="First Name" placeholderTextColor="#888" />
                                    <Text style={styles.inputLabel}>Last Name</Text><TextInput style={styles.inputNew} value={editLastName} onChangeText={setEditLastName} placeholder="Last Name" placeholderTextColor="#888" />
                                    <Text style={styles.inputLabel}>Phone</Text><TextInput style={styles.inputNew} value={editPhone} onChangeText={setEditPhone} placeholder="Phone" placeholderTextColor="#888" />
                                    <TouchableOpacity style={styles.saveBtnNew} onPress={saveProfile}><Text style={styles.btnTextWhite}>Save Changes</Text></TouchableOpacity>
                                </ScrollView>
                            ) : (
                                <View style={{alignItems:'center', width:'100%'}}>
                                    <Text style={styles.profileNameNew}>{user?.first_name} {user?.last_name}</Text>
                                    <Text style={styles.profileEmailNew}>{user?.stall_name}</Text>
                                    <TouchableOpacity style={styles.menuItem} onPress={() => { setProfileModalVisible(false); setHelpModalVisible(true); }}><View style={[styles.menuIconBox, {backgroundColor:'#FFC107'}]}><Ionicons name="help-buoy" size={20} color="#FFF" /></View><Text style={styles.menuItemText}>Help Center</Text><Ionicons name="chevron-forward" size={20} color="#ccc" /></TouchableOpacity>
                                </View>
                            )}
                            {!isProfileEditing && <TouchableOpacity style={styles.logoutBtn} onPress={handleLogout}><Text style={styles.logoutText}>LOGOUT</Text></TouchableOpacity>}
                            <TouchableOpacity style={styles.closeBtnSimple} onPress={() => setProfileModalVisible(false)}><Text style={styles.btnTextDark}>Close</Text></TouchableOpacity>
                        </View>
                    </View>
                </View>
            </Modal>

            {/* HELP MODAL */}
            <Modal animationType="slide" transparent={true} visible={helpModalVisible} onRequestClose={() => setHelpModalVisible(false)}>
                <View style={styles.modalOverlay}><View style={styles.modalContent}>
                    <Text style={styles.modalTitle}>Vendor Support</Text>
                    <View style={styles.contactBox}><Ionicons name="call" size={30} color="#76944C" /><Text style={{fontWeight:'bold', marginTop:10}}>Admin Hotline: 0912-345-6789</Text></View>
                    <TouchableOpacity style={styles.modalCloseBtn} onPress={() => setHelpModalVisible(false)}><Text style={styles.btnTextDark}>Close</Text></TouchableOpacity>
                </View></View>
            </Modal>

            {/* ORDER DETAILS MODAL */}
            <Modal visible={orderModalVisible} animationType="slide" transparent>
                <View style={styles.modalOverlay}>
                    <View style={styles.modalContent}>
                        <Text style={styles.modalTitle}>Order #{selectedOrder?.order_id}</Text>
                        <ScrollView style={{maxHeight: 200}}>
                            <Text style={{fontWeight:'bold', marginBottom:5}}>Items:</Text>
                            {selectedOrder?.items.map((i,x)=><Text key={x} style={{fontSize:14, marginBottom:2}}>• {i.qty}x {i.product}</Text>)}
                        </ScrollView>
                        <View style={{flexDirection:'row', gap:10, marginTop:20}}>
                            {selectedOrder?.status==='pending' && (
                                <>
                                    <TouchableOpacity style={[styles.modalBtn, {backgroundColor:'#4CAF50'}]} onPress={()=>updateOrderStatus(selectedOrder.order_id, 'processing')}>
                                        <Text style={styles.btnTextWhite}>Accept</Text>
                                    </TouchableOpacity>
                                    <TouchableOpacity style={[styles.modalBtn, {backgroundColor:'#F44336'}]} onPress={()=>updateOrderStatus(selectedOrder.order_id, 'cancelled')}>
                                        <Text style={styles.btnTextWhite}>Reject</Text>
                                    </TouchableOpacity>
                                </>
                            )}
                            {selectedOrder?.status==='processing' && (
                                <TouchableOpacity style={[styles.modalBtn, {backgroundColor:'#2196F3'}]} onPress={()=>updateOrderStatus(selectedOrder.order_id, 'ready')}>
                                    <Text style={styles.btnTextWhite}>Mark Ready</Text>
                                </TouchableOpacity>
                            )}
                        </View>
                        <TouchableOpacity style={[styles.modalCloseBtn, {marginTop:10}]} onPress={()=>setOrderModalVisible(false)}>
                            <Text style={styles.btnTextDark}>Close</Text>
                        </TouchableOpacity>
                    </View>
                </View>
            </Modal>
            
            {/* ADD/EDIT PRODUCT MODAL */}
            <Modal visible={modalVisible} animationType="slide" transparent>
                <View style={styles.modalOverlay}>
                    <View style={styles.modalContent}>
                        <Text style={styles.modalTitle}>{editMode?'Edit':'Add'} Product</Text>
                        <ScrollView>
                            <TouchableOpacity onPress={pickImage} style={styles.imagePicker}>
                                {prodImage?<Image source={{uri:prodImage}} style={{width:100, height:100}}/>:<Text>Add Image</Text>}
                            </TouchableOpacity>
                            <TextInput style={styles.inputNew} placeholder="Name" value={prodName} onChangeText={setProdName} placeholderTextColor="#888"/>
                            <TextInput style={styles.inputNew} placeholder="Price" value={prodPrice} onChangeText={setProdPrice} keyboardType="numeric" placeholderTextColor="#888"/>
                            <TextInput style={styles.inputNew} placeholder="Stock" value={prodStock} onChangeText={setProdStock} keyboardType="numeric" placeholderTextColor="#888"/>
                        </ScrollView>
                        <TouchableOpacity style={styles.saveBtnNew} onPress={saveProduct}>
                            <Text style={styles.btnTextWhite}>Save</Text>
                        </TouchableOpacity>
                        <TouchableOpacity style={styles.closeBtnSimple} onPress={()=>setModalVisible(false)}>
                            <Text style={styles.btnTextDark}>Cancel</Text>
                        </TouchableOpacity>
                    </View>
                </View>
            </Modal>

        </ImageBackground>
    );
};

const styles = StyleSheet.create({
    background: { flex: 1 },
    header: { backgroundColor: '#FFC107', padding: 15, paddingTop: 40, borderBottomLeftRadius: 20, borderBottomRightRadius: 20 },
    headerRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
    storeNameContainer: { marginTop: 10, alignItems: 'center', justifyContent: 'center', flexDirection: 'row' },
    headerStoreName: { fontSize: 20, fontWeight: 'bold', color: '#385E1E', textAlign: 'center' },
    userPill: { flexDirection: 'row', backgroundColor: 'rgba(255,255,255,0.3)', padding: 5, paddingRight: 10, borderRadius: 20, alignItems: 'center' },
    avatarImg: { width: 30, height: 30, borderRadius: 15, marginRight: 5, borderWidth: 1, borderColor: '#fff' },
    userPillText: { color: '#FFF', fontWeight: 'bold', fontSize: 12 },
    scrollContent: { padding: 15 },
    widgetsContainer: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 20 },
    widgetCard: { backgroundColor: '#FFF', width: '31%', padding: 10, borderRadius: 10, elevation: 3, alignItems: 'center', justifyContent: 'center', height: 100 },
    widgetTitle: { fontSize: 10, fontWeight: 'bold', color: '#666', marginBottom: 5 },
    ratingText: { fontSize: 18, fontWeight: 'bold', color: '#FFC107' },
    salesTotal: { fontSize: 18, fontWeight: 'bold', color: '#2E7D32' },
    statusBtn: { width: '100%', padding: 5, borderRadius: 10, alignItems: 'center' },
    
    // Status Buttons (Active/Inactive)
    btnOpen: { backgroundColor: '#FFF9C4' },
    btnOpenActive: { backgroundColor: '#FFC107' },
    btnClose: { backgroundColor: '#E0E0E0' },
    btnCloseActive: { backgroundColor: '#9E9E9E' },
    
    // Text Colors for Status Buttons
    textYellow: { color: '#FBC02D', fontWeight: 'bold', fontSize: 10 },
    textGray: { color: '#757575', fontWeight: 'bold', fontSize: 10 },
    textWhite: { color: '#FFF', fontWeight: 'bold', fontSize: 10 },

    tabs: { flexDirection: 'row', backgroundColor: '#FFF', borderRadius: 10, marginBottom: 10, elevation: 2 },
    tab: { flex: 1, padding: 15, alignItems: 'center', borderBottomWidth: 3, borderBottomColor: 'transparent' },
    activeTab: { borderBottomColor: '#76944C' },
    tabText: { fontWeight: 'bold', color: '#999' },
    activeTabText: { color: '#76944C' },
    mainPanel: { flex: 1, backgroundColor: 'rgba(255,255,255,0.8)', borderRadius: 15, padding: 10 },
    card: { backgroundColor: '#FFF', padding: 15, borderRadius: 10, marginBottom: 10, elevation: 2, borderLeftWidth: 5, borderLeftColor: '#76944C' },
    rowBetween: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 5 },
    orderId: { fontWeight: 'bold', fontSize: 16 },
    statusBadge: { paddingHorizontal: 8, paddingVertical: 2, borderRadius: 5, backgroundColor:'#EEE', fontSize: 10, fontWeight: 'bold' },
    prodCard: { flexDirection: 'row', backgroundColor: '#FFF', padding: 10, borderRadius: 10, marginBottom: 10, alignItems: 'center', elevation: 1 },
    prodImg: { width: 60, height: 60, borderRadius: 5 },
    prodName: { fontWeight: 'bold', fontSize: 16 },
    fab: { position: 'absolute', bottom: 20, right: 20, backgroundColor: '#FFC107', width: 60, height: 60, borderRadius: 30, justifyContent: 'center', alignItems: 'center', elevation: 5 },
    
    // Modals
    modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', justifyContent: 'center', alignItems: 'center' },
    modalContent: { backgroundColor: '#FFF', width: '90%', borderRadius: 15, padding: 20, maxHeight: '80%' },
    modalTitle: { fontSize: 20, fontWeight: 'bold', marginBottom: 15, textAlign:'center' },
    modalCloseBtn: { padding: 10, backgroundColor: '#EEE', borderRadius: 10, alignItems: 'center', width: '100%' },
    modalBtn: { padding: 10, borderRadius: 10, flex: 1, alignItems:'center', marginHorizontal: 2 },
    
    // Explicit Text Styles for Buttons
    btnTextWhite: { color: '#FFFFFF', fontWeight: 'bold', fontSize: 14, textAlign: 'center' },
    btnTextDark: { color: '#333333', fontWeight: 'bold', fontSize: 14, textAlign: 'center' },

    profileCardNew: { backgroundColor: '#FFF', width: '90%', borderRadius: 20, overflow: 'hidden', alignItems: 'center', maxHeight:'85%' },
    profileHeaderBg: { width: '100%', height: 80, backgroundColor: '#FFD21F' },
    profileAvatarContainer: { marginTop: -40, marginBottom: 10 },
    profileAvatarNew: { width: 90, height: 90, borderRadius: 45, borderWidth: 4, borderColor: '#FFF' },
    profileBody: { width:'100%', padding: 20, paddingTop: 0 },
    profileRowBetween: { flexDirection:'row', justifyContent:'space-between', alignItems:'center', marginBottom: 10 },
    profileTitleNew: { fontSize: 20, fontWeight: 'bold', color: '#385E1E' },
    profileNameNew: { fontSize: 22, fontWeight: 'bold', color: '#333', textAlign:'center' },
    profileEmailNew: { color: '#666', textAlign:'center', marginBottom: 20 },
    menuItem: { flexDirection:'row', alignItems:'center', backgroundColor:'#F5F5F5', padding: 15, borderRadius: 12, width: '100%', marginBottom: 10 },
    menuIconBox: { width: 35, height: 35, borderRadius: 10, backgroundColor: '#76944C', justifyContent:'center', alignItems:'center', marginRight: 15 },
    menuItemText: { flex: 1, fontSize: 16, fontWeight: '600', color:'#444' },
    logoutBtn: { backgroundColor: '#FF6B6B', padding: 15, borderRadius: 12, alignItems: 'center', marginTop: 10 },
    logoutText: { color: '#FFF', fontWeight: 'bold' },
    closeBtnSimple: { alignSelf:'center', marginTop:15, padding:10 },
    
    // INPUT STYLE FIX: Forced Colors
    inputNew: { 
        borderBottomWidth: 1, 
        borderBottomColor: '#DDD', 
        paddingVertical: 8, 
        fontSize: 16, 
        color: '#000000', // Force Black
        backgroundColor: '#FFFFFF', // Force White
        marginBottom: 10 
    },
    inputLabel: { fontSize: 12, color: '#888', marginTop: 10 },
    saveBtnNew: { backgroundColor: '#4CAF50', padding: 15, borderRadius: 12, alignItems: 'center', marginTop: 20 },
    contactBox: { alignItems:'center', marginTop: 20, padding: 20, backgroundColor: '#F0F4C3', borderRadius: 15 },
    imagePicker: { alignSelf:'center', height:100, width:100, backgroundColor:'#EEE', justifyContent:'center', alignItems:'center', marginBottom:15, borderRadius:10 },
    empty: { textAlign:'center', marginTop:50, color:'#999' }
});

export default VendorDashboard;