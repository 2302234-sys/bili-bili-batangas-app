import React, { useEffect, useState, useCallback } from 'react';
import { View, Text, StyleSheet, FlatList, TouchableOpacity, Image, Modal, Alert, ScrollView, ActivityIndicator, ImageBackground, RefreshControl, TextInput } from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import api, { IMG_URL } from '../services/api';
import { useFocusEffect } from '@react-navigation/native';

const RiderDashboard = ({ navigation }) => {
    // --- STATE ---
    const [user, setUser] = useState(null);
    const [activeTab, setActiveTab] = useState('active');
    const [deliveries, setDeliveries] = useState([]);
    const [history, setHistory] = useState([]);
    const [loading, setLoading] = useState(true);
    const [refreshing, setRefreshing] = useState(false);
    const [isOnline, setIsOnline] = useState(false);
    const [stats, setStats] = useState({ earnings: 0, count: 0, rating: '0.0' });

    // Modals
    const [profileModalVisible, setProfileModalVisible] = useState(false);
    const [orderModalVisible, setOrderModalVisible] = useState(false); 
    const [helpModalVisible, setHelpModalVisible] = useState(false); // <--- NEW STATE
    const [selectedOrder, setSelectedOrder] = useState(null); 

    // Profile Edit
    const [isProfileEditing, setIsProfileEditing] = useState(false);
    const [editFullName, setEditFullName] = useState('');
    const [editPhone, setEditPhone] = useState('');
    const [editAddress, setEditAddress] = useState('');
    const [editPassword, setEditPassword] = useState('');
    const [editProfileImage, setEditProfileImage] = useState(null);

    useFocusEffect(useCallback(() => { loadDashboardData(); }, []));

    const loadDashboardData = async () => {
        setLoading(true);
        await Promise.all([fetchProfile(), fetchDeliveries(), fetchHistory()]);
        setLoading(false);
        setRefreshing(false);
    };

    const onRefresh = () => { setRefreshing(true); loadDashboardData(); };

    const fetchProfile = async () => {
        try {
            const res = await api.get('/get_current_user.php');
            if (res.data.success) {
                const u = res.data.user;
                setUser(u);
                setIsOnline(u.availability_status === 'yes');
                setEditFullName(u.name || u.full_name || '');
                setEditPhone(u.phone || '');
                setEditAddress(u.address || '');
            }
        } catch (e) { console.log(e); }
    };

    const fetchDeliveries = async () => {
        try {
            const res = await api.get('/get_available_deliveries.php');
            if (res.data.success && Array.isArray(res.data.deliveries)) {
                const validDeliveries = res.data.deliveries.filter(item => item !== null && item !== undefined);
                setDeliveries(validDeliveries);
            } else {
                setDeliveries([]);
            }
        } catch (e) { console.log(e); }
    };

    const fetchHistory = async () => {
        try {
            const res = await api.get('/get_rider_history.php');
            if (res.data.success) {
                setHistory(res.data.history || []);
                const totalEarnings = (res.data.history || []).reduce((sum, item) => sum + parseFloat(item.fee || 0), 0);
                setStats({ earnings: totalEarnings, count: (res.data.history || []).length, rating: '4.9' });
            }
        } catch (e) { console.log(e); }
    };

    const toggleStatus = async () => {
        const newStatus = isOnline ? 'no' : 'yes';
        setIsOnline(!isOnline); 
        try {
            const formData = new FormData(); formData.append('status', newStatus);
            await api.post('/update_rider_status.php', formData);
        } catch (e) { setIsOnline(isOnline); }
    };

    const handleAction = async (orderId, actionType, confirmationMsg) => {
        Alert.alert("Confirm Action", confirmationMsg, [
            { text: "Cancel", style: "cancel" },
            { text: "Proceed", onPress: async () => {
                try {
                    const formData = new FormData(); formData.append('order_id', orderId); formData.append('action', actionType);
                    const res = await api.post('/rider_action.php', formData);
                    if (res.data.success) {
                        setOrderModalVisible(false); fetchDeliveries(); if (actionType === 'complete') fetchHistory(); 
                    } else { Alert.alert("Error", res.data.message); }
                } catch (e) { Alert.alert("Error", "Network Error"); }
            }}
        ]);
    };

    const handleLogout = () => { Alert.alert("Logout", "Sure?", [{ text: "Cancel" }, { text: "Logout", onPress: () => navigation.replace('Login') }]); };
    const openOrderDetails = (order, isHistory = false) => { const orderData = isHistory ? { ...order, status: 'delivered', is_mine: true, is_history: true } : { ...order, is_history: false }; setSelectedOrder(orderData); setOrderModalVisible(true); };
    const pickProfileImage = async () => { if (!isProfileEditing) return; let result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ImagePicker.MediaTypeOptions.Images, allowsEditing: true, aspect: [1, 1], quality: 0.5 }); if (!result.canceled) setEditProfileImage(result.assets[0].uri); };
    const saveProfile = async () => { 
        const formData = new FormData(); formData.append('full_name', editFullName); formData.append('phone', editPhone); formData.append('address', editAddress);
        if (editPassword) formData.append('new_password', editPassword);
        if (editProfileImage && !editProfileImage.includes('http')) { let filename = editProfileImage.split('/').pop(); let type = `image/${filename.split('.').pop()}`; formData.append('profile_image', { uri: editProfileImage, name: filename, type }); }
        await api.post('/update_profile.php', formData); setIsProfileEditing(false); fetchProfile();
    };

    const renderDeliveryCard = ({ item }) => {
        if (!item) return null; 
        let statusColor = '#999';
        if (!item.is_mine) statusColor = '#FFC107'; 
        else if (item.status === 'accepted') statusColor = '#2196F3';
        else if (item.status === 'at_vendor') statusColor = '#9C27B0';
        else if (item.status === 'picked_up') statusColor = '#FF9800';

        return (
            <TouchableOpacity style={styles.card} onPress={() => openOrderDetails(item)}>
                <View style={styles.rowBetween}><Text style={styles.orderId}>#{item.order_id}</Text><Text style={[styles.statusBadge, {backgroundColor: statusColor}]}>{item.status ? item.status.toUpperCase() : 'UNKNOWN'}</Text></View>
                <Text style={styles.label}>Customer:</Text><Text style={styles.value}>{item.customer}</Text>
                <Text style={styles.label}>Address:</Text><Text style={styles.value}>{item.address}</Text>
            </TouchableOpacity>
        );
    };

    const renderHistoryItem = ({ item }) => {
        if (!item) return null;
        return (
            <TouchableOpacity style={[styles.card, {borderLeftColor: '#4CAF50'}]} onPress={() => openOrderDetails(item, true)}>
                <View style={styles.rowBetween}><Text style={styles.orderId}>#{item.id}</Text><Text style={[styles.statusBadge, {backgroundColor: '#4CAF50'}]}>DELIVERED</Text></View>
                <Text style={styles.label}>{item.date}</Text><Text style={styles.value}>{item.address}</Text>
            </TouchableOpacity>
        );
    };

    const renderModalButtons = () => {
        if (!selectedOrder) return null; 
        if (selectedOrder.is_history) return null; 
        const item = selectedOrder;
        
        if (!item.is_mine) return <TouchableOpacity style={[styles.actionBtn, styles.btnGreen]} onPress={() => handleAction(item.order_id, 'accept', 'Accept?')}>
            <Text style={styles.btnText}>ACCEPT ORDER</Text>
        </TouchableOpacity>;
        else if (item.status === 'accepted') return <TouchableOpacity style={[styles.actionBtn, styles.btnBlue]} onPress={() => handleAction(item.order_id, 'arrive_vendor', 'At shop?')}>
            <Text style={styles.btnText}>I'M AT THE SHOP</Text>
        </TouchableOpacity>;
        else if (item.status === 'at_vendor') return <TouchableOpacity style={[styles.actionBtn, styles.btnBlue]} onPress={() => handleAction(item.order_id, 'confirm_pickup', 'Picked up?')}>
            <Text style={styles.btnText}>CONFIRM PICKUP</Text>
        </TouchableOpacity>;
        else if (item.status === 'picked_up') return <TouchableOpacity style={[styles.actionBtn, styles.btnGreen]} onPress={() => handleAction(item.order_id, 'complete', 'Delivered?')}>
            <Text style={styles.btnText}>MARK AS DELIVERED</Text>
        </TouchableOpacity>;
        return null;
    };

    return (
        <ImageBackground source={{ uri: `${IMG_URL}/pics/bg.png` }} style={styles.background} resizeMode="cover">
            <View style={styles.header}>
                <View style={styles.headerRow}>
                    <Image source={{ uri: `${IMG_URL}/pics/headerlogo.png` }} style={{ width: 180, height: 60, resizeMode:'contain' }} />
                    <View style={{flex:1}}/>
                    <TouchableOpacity style={styles.userPill} onPress={() => setProfileModalVisible(true)}>
                        {user && user.profile_image ? <Image source={{ uri: `${IMG_URL}/${user.profile_image}` }} style={styles.avatarImg} /> : <Ionicons name="person-circle" size={30} color="#FFF" style={{marginRight:5}} />}
                        <Text style={styles.userPillText}>{(user && (user.name || user.full_name)) ? (user.name || user.full_name).split(' ')[0] : 'Rider'}</Text>
                    </TouchableOpacity>
                </View>
            </View>

            <ScrollView contentContainerStyle={styles.scrollContent} refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}>
                <View style={styles.widgetsContainer}>
                    <View style={styles.widgetCard}><Text style={styles.widgetTitle}>STATUS</Text><TouchableOpacity style={[styles.statusBtn, isOnline ? styles.btnOpenActive : styles.btnCloseActive]} onPress={toggleStatus}><Text style={styles.textWhite}>{isOnline ? 'ONLINE' : 'OFFLINE'}</Text></TouchableOpacity></View>
                    <View style={styles.widgetCard}><Text style={styles.widgetTitle}>RATING</Text><Text style={styles.salesTotal}>⭐ {stats.rating}</Text></View>
                    <View style={styles.widgetCard}><Text style={[styles.widgetTitle, {color:'#2E7D32'}]}>EARNED</Text><Text style={styles.salesTotal}>₱{stats.earnings}</Text></View>
                </View>
                <View style={styles.tabs}>
                    <TouchableOpacity style={[styles.tab, activeTab === 'active' && styles.activeTab]} onPress={() => setActiveTab('active')}><Text style={[styles.tabText, activeTab === 'active' && styles.activeTabText]}>Active Jobs</Text></TouchableOpacity>
                    <TouchableOpacity style={[styles.tab, activeTab === 'history' && styles.activeTab]} onPress={() => setActiveTab('history')}><Text style={[styles.tabText, activeTab === 'history' && styles.activeTabText]}>History</Text></TouchableOpacity>
                </View>
                <View style={styles.mainPanel}>
                    {loading ? <ActivityIndicator size="large" color="#76944C" /> : (
                        activeTab === 'active' ? (
                            <FlatList data={isOnline ? deliveries : []} renderItem={renderDeliveryCard} keyExtractor={i => i.order_id.toString()} scrollEnabled={false} ListEmptyComponent={<Text style={styles.emptyText}>{isOnline ? "No jobs." : "You are Offline."}</Text>} />
                        ) : (
                            <FlatList data={history} renderItem={renderHistoryItem} keyExtractor={i => i.id.toString()} scrollEnabled={false} ListEmptyComponent={<Text style={styles.emptyText}>No history.</Text>} />
                        )
                    )}
                </View>
            </ScrollView>

            {/* PROFILE MODAL */}
            <Modal visible={profileModalVisible} animationType="fade" transparent>
                <View style={styles.modalOverlay}>
                    <View style={styles.profileCardNew}>
                        <View style={styles.profileHeaderBg} />
                        <TouchableOpacity onPress={pickProfileImage} disabled={!isProfileEditing} style={styles.profileAvatarContainer}>
                            <Image source={{ uri: editProfileImage ? editProfileImage : (user?.profile_image ? `${IMG_URL}/${user.profile_image}` : 'https://via.placeholder.com/100') }} style={styles.profileAvatarNew} />
                        </TouchableOpacity>
                        <View style={styles.profileBody}>
                            <View style={styles.profileRowBetween}><Text style={styles.profileTitleNew}>Rider Profile</Text><TouchableOpacity onPress={() => setIsProfileEditing(!isProfileEditing)}><Text style={{color:'#76944C', fontWeight:'bold'}}>{isProfileEditing ? 'Cancel' : 'Edit'}</Text></TouchableOpacity></View>
                            {isProfileEditing ? (
                                <ScrollView style={{maxHeight: 300}}>
                                    <Text style={styles.inputLabel}>Name</Text><TextInput style={styles.inputNew} value={editFullName} onChangeText={setEditFullName} />
                                    <Text style={styles.inputLabel}>Phone</Text><TextInput style={styles.inputNew} value={editPhone} onChangeText={setEditPhone} />
                                    <TouchableOpacity style={styles.saveBtnNew} onPress={saveProfile}><Text style={styles.btnTextWhite}>Save Changes</Text></TouchableOpacity>
                                </ScrollView>
                            ) : (
                                <View style={{alignItems:'center', width:'100%'}}>
                                    <Text style={styles.profileNameNew}>{user?.name || user?.full_name}</Text>
                                    <Text style={styles.profileEmailNew}>{user?.vehicle_plate}</Text>
                                    
                                    {/* --- NEW HELP CENTER BUTTON --- */}
                                    <View style={styles.menuContainer}>
                                        <TouchableOpacity style={styles.menuItem} onPress={() => { setProfileModalVisible(false); setHelpModalVisible(true); }}>
                                            <View style={[styles.menuIconBox, {backgroundColor:'#FFC107'}]}><Ionicons name="help-buoy" size={20} color="#FFF" /></View>
                                            <Text style={styles.menuItemText}>Help Center</Text>
                                            <Ionicons name="chevron-forward" size={20} color="#ccc" />
                                        </TouchableOpacity>
                                    </View>
                                </View>
                            )}
                            {!isProfileEditing && <TouchableOpacity style={styles.logoutBtn} onPress={handleLogout}><Text style={styles.logoutText}>LOGOUT</Text></TouchableOpacity>}
                            <TouchableOpacity style={styles.closeBtnSimple} onPress={() => setProfileModalVisible(false)}><Text style={styles.btnTextDark}>Close</Text></TouchableOpacity>
                        </View>
                    </View>
                </View>
            </Modal>

            {/* HELP MODAL (NEW) */}
            <Modal animationType="slide" transparent={true} visible={helpModalVisible} onRequestClose={() => setHelpModalVisible(false)}>
                <View style={styles.modalOverlay}>
                    <View style={styles.modalContent}>
                        <Text style={styles.modalTitle}>Rider Support</Text>
                        <View style={styles.contactBox}>
                            <Ionicons name="call" size={30} color="#76944C" />
                            <Text style={{fontWeight:'bold', marginTop:10}}>Rider Hotline: 0912-345-6789</Text>
                            <Text style={{color:'#666', marginTop:5}}>report@bilibili.com</Text>
                        </View>
                        <TouchableOpacity style={[styles.modalCloseBtn, {marginTop:20}]} onPress={() => setHelpModalVisible(false)}>
                            <Text style={styles.btnTextDark}>Close</Text>
                        </TouchableOpacity>
                    </View>
                </View>
            </Modal>
            
            {/* Order Modal */}
            <Modal visible={orderModalVisible} animationType="slide" transparent><View style={styles.modalOverlay}><View style={styles.modalContent}><Text style={styles.modalTitle}>Job Details</Text><Text>{selectedOrder?.address}</Text><View style={{marginTop:10}}>{renderModalButtons()}</View><TouchableOpacity style={styles.closeBtnSimple} onPress={()=>setOrderModalVisible(false)}><Text style={styles.btnTextDark}>Close</Text></TouchableOpacity></View></View></Modal>
        </ImageBackground>
    );
};

const styles = StyleSheet.create({
    background: { flex: 1 },
    header: { backgroundColor: '#FFC107', padding: 15, paddingTop: 40, borderBottomLeftRadius: 20, borderBottomRightRadius: 20 },
    headerRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
    userPill: { flexDirection: 'row', backgroundColor: 'rgba(255,255,255,0.3)', padding: 5, paddingRight: 10, borderRadius: 20, alignItems: 'center' },
    avatarImg: { width: 30, height: 30, borderRadius: 15, marginRight: 5, borderWidth: 1, borderColor: '#fff' },
    userPillText: { color: '#FFF', fontWeight: 'bold', fontSize: 12 },
    scrollContent: { padding: 15 },
    widgetsContainer: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 20 },
    widgetCard: { backgroundColor: '#FFF', width: '31%', padding: 10, borderRadius: 10, elevation: 3, alignItems: 'center', justifyContent: 'center', height: 100 },
    widgetTitle: { fontSize: 10, fontWeight: 'bold', color: '#666', marginBottom: 5 },
    salesTotal: { fontSize: 20, fontWeight: 'bold', color: '#2E7D32' },
    statusBtn: { width: '100%', padding: 8, borderRadius: 10, alignItems: 'center' },
    btnOpenActive: { backgroundColor: '#4CAF50' }, 
    btnCloseActive: { backgroundColor: '#F44336' },
    textWhite: { color: '#FFF', fontWeight: 'bold', fontSize: 11 },
    tabs: { flexDirection: 'row', backgroundColor: '#FFF', borderRadius: 10, marginBottom: 10, elevation: 2 },
    tab: { flex: 1, padding: 15, alignItems: 'center', borderBottomWidth: 3, borderBottomColor: 'transparent' },
    activeTab: { borderBottomColor: '#76944C' },
    tabText: { fontWeight: 'bold', color: '#999' },
    activeTabText: { color: '#76944C' },
    mainPanel: { flex: 1, backgroundColor: 'rgba(255,255,255,0.8)', borderRadius: 15, padding: 10 },
    card: { backgroundColor: '#FFF', padding: 15, borderRadius: 10, marginBottom: 10, elevation: 2, borderLeftWidth: 5, borderLeftColor: '#FFC107' },
    rowBetween: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 10 },
    orderId: { fontWeight: 'bold', fontSize: 16 },
    statusBadge: { paddingHorizontal: 8, paddingVertical: 2, borderRadius: 5, color: '#FFF', fontSize: 10, fontWeight: 'bold' },
    label: { fontSize: 12, color: '#888', marginTop: 5 },
    value: { fontSize: 14, fontWeight: '600', color: '#333' },
    divider: { height: 1, backgroundColor: '#EEE', marginVertical: 10 },
    actionBtn: { padding: 12, borderRadius: 5, alignItems: 'center', width: '100%' },
    btnGreen: { backgroundColor: '#4CAF50' },
    btnBlue: { backgroundColor: '#2196F3' },
    btnText: { color: '#FFF', fontWeight: 'bold', fontSize: 14 },
    emptyText: { textAlign:'center', color:'#999', marginTop: 20 },
    
    // Unified Modal & Profile Styles
    modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', justifyContent: 'center', alignItems: 'center' },
    modalContent: { backgroundColor: '#FFF', width: '90%', borderRadius: 15, padding: 20, maxHeight: '80%' },
    modalTitle: { fontSize: 20, fontWeight: 'bold', marginBottom: 15, textAlign:'center' },
    modalCloseBtn: { padding: 10, backgroundColor: '#EEE', borderRadius: 10, alignItems: 'center', width: '100%' },
    profileCardNew: { backgroundColor: '#FFF', width: '90%', borderRadius: 20, overflow: 'hidden', alignItems: 'center', maxHeight:'85%' },
    profileHeaderBg: { width: '100%', height: 80, backgroundColor: '#FFD21F' },
    profileAvatarContainer: { marginTop: -40, marginBottom: 10 },
    profileAvatarNew: { width: 90, height: 90, borderRadius: 45, borderWidth: 4, borderColor: '#FFF' },
    profileBody: { width:'100%', padding: 20, paddingTop: 0 },
    profileRowBetween: { flexDirection:'row', justifyContent:'space-between', alignItems:'center', marginBottom: 10 },
    profileTitleNew: { fontSize: 20, fontWeight: 'bold', color: '#385E1E' },
    profileNameNew: { fontSize: 22, fontWeight: 'bold', color: '#333', textAlign:'center' },
    profileEmailNew: { color: '#666', textAlign:'center', marginBottom: 20 },
    logoutBtn: { backgroundColor: '#FF6B6B', padding: 15, borderRadius: 12, alignItems: 'center', marginTop: 10 },
    logoutText: { color: '#FFF', fontWeight: 'bold' },
    closeBtnSimple: { alignSelf:'center', marginTop:15, padding:10 },
    inputNew: { borderBottomWidth: 1, borderBottomColor: '#DDD', paddingVertical: 8, fontSize: 16, color: '#333', marginBottom: 10 },
    inputLabel: { fontSize: 12, color: '#888', marginTop: 10 },
    saveBtnNew: { backgroundColor: '#4CAF50', padding: 15, borderRadius: 12, alignItems: 'center', marginTop: 20 },
    btnTextDark: { color: '#333', fontWeight: 'bold' },
    btnTextWhite: { color: '#FFF', fontWeight: 'bold' },
    
    // Menu
    menuContainer: { gap: 10, width: '100%', marginVertical: 10 },
    menuItem: { flexDirection:'row', alignItems:'center', backgroundColor:'#F5F5F5', padding: 15, borderRadius: 12, width: '100%' },
    menuIconBox: { width: 35, height: 35, borderRadius: 10, backgroundColor: '#76944C', justifyContent:'center', alignItems:'center', marginRight: 15 },
    menuItemText: { flex: 1, fontSize: 16, fontWeight: '600', color:'#444' },
    
    contactBox: { alignItems:'center', marginTop: 20, padding: 20, backgroundColor: '#F0F4C3', borderRadius: 15 }
});

export default RiderDashboard;