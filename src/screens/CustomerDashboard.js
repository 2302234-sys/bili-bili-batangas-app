import React, { useEffect, useState, useCallback } from 'react';
import { View, Text, StyleSheet, FlatList, Image, TouchableOpacity, TextInput, ActivityIndicator, Alert, StatusBar, Modal, ScrollView, RefreshControl, ImageBackground } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import api, { IMG_URL } from '../services/api'; 
import { useFocusEffect } from '@react-navigation/native';

const CustomerDashboard = ({ navigation }) => {
    // Data State
    const [allProducts, setAllProducts] = useState([]);
    const [filteredProducts, setFilteredProducts] = useState([]);
    const [cartCount, setCartCount] = useState(0); 
    const [user, setUser] = useState(null);
    const [shops, setShops] = useState([]); 
    
    // UI State
    const [loading, setLoading] = useState(true);
    const [refreshing, setRefreshing] = useState(false);
    const [searchText, setSearchText] = useState('');          
    const [selectedCategory, setSelectedCategory] = useState('Palengke Picks');

    // Modals
    const [productModalVisible, setProductModalVisible] = useState(false);
    const [profileModalVisible, setProfileModalVisible] = useState(false);
    const [shopsModalVisible, setShopsModalVisible] = useState(false); 
    const [historyModalVisible, setHistoryModalVisible] = useState(false);
    const [helpModalVisible, setHelpModalVisible] = useState(false);
    const [ratingModalVisible, setRatingModalVisible] = useState(false);
    
    // Selected Data
    const [selectedProduct, setSelectedProduct] = useState(null);
    const [orderHistory, setOrderHistory] = useState([]);
    const [ratingOrder, setRatingOrder] = useState(null);
    const [stars, setStars] = useState(5);

    // Profile Edit
    const [isEditing, setIsEditing] = useState(false);
    const [editFirstName, setEditFirstName] = useState('');
    const [editLastName, setEditLastName] = useState('');
    const [editPhone, setEditPhone] = useState('');
    const [editAddress, setEditAddress] = useState('');
    const [editPassword, setEditPassword] = useState('');
    const [editImage, setEditImage] = useState(null);

    const categories = ['All', 'Meat & Poultry', 'Fish & Seafood', 'Vegetables', 'Fruits', 'Rice & Grains', 'Eggs & Dairy', 'Spices & Condiments', 'Dried Goods', 'Snacks & Kakanin', 'Home Essentials'];

    useFocusEffect(useCallback(() => { loadData(); loadCartCount(); }, []));

    const loadData = async () => {
        await Promise.all([fetchUser(), fetchProducts(), fetchShops()]);
        setLoading(false);
        setRefreshing(false);
    };

    const loadCartCount = async () => {
        const saved = await AsyncStorage.getItem('bilibili_cart');
        const items = saved ? JSON.parse(saved) : [];
        setCartCount(items.reduce((sum, item) => sum + item.quantity, 0));
    };

    const onRefresh = () => {
        setRefreshing(true);
        setSelectedCategory('Palengke Picks'); 
        setSearchText('');
        loadData();
    };

    const fetchUser = async () => {
        try {
            const res = await api.get('/get_current_user.php');
            if (res.data.success) {
                setUser(res.data.user);
                setEditFirstName(res.data.user.first_name);
                setEditLastName(res.data.user.last_name);
                setEditPhone(res.data.user.phone);
                setEditAddress(res.data.user.address);
            }
        } catch (e) {}
    };

    const fetchProducts = async () => {
        try {
            const res = await api.get('/get_products.php');
            if (res.data.success) {
                setAllProducts(res.data.products);
                setFilteredProducts(res.data.products.slice(0, 6)); 
            }
        } catch (e) {}
    };

    const fetchShops = async () => {
        try {
            const res = await api.get('/get_shops.php');
            if (res.data.success) setShops(res.data.shops);
        } catch (e) {}
    };

    const fetchOrderHistory = async () => {
        try {
            const res = await api.get('/get_customer_orders.php');
            if (res.data.success) setOrderHistory(res.data.orders);
        } catch (e) {}
    };

    // --- OPTIMIZED SEARCH ---
    useEffect(() => {
        const timeoutId = setTimeout(() => {
            let result = allProducts;
            if (searchText.trim() !== '') {
                const lower = searchText.toLowerCase();
                result = allProducts.filter(p => p.product_name.toLowerCase().includes(lower) || p.vendor_name.toLowerCase().includes(lower));
            } else {
                if (selectedCategory === 'Palengke Picks') result = allProducts.slice(0, 6);
                else if (selectedCategory === 'All') result = allProducts; 
                else result = allProducts.filter(p => p.category && p.category.toLowerCase().includes(selectedCategory.toLowerCase()));
            }
            setFilteredProducts(result);
        }, 300); 
        return () => clearTimeout(timeoutId);
    }, [searchText, selectedCategory, allProducts]);

    const handleCategorySelect = (item) => {
        setSelectedCategory(item);
        setSearchText('');
    };

    const addToCart = async (product) => {
        const saved = await AsyncStorage.getItem('bilibili_cart');
        let newCart = saved ? JSON.parse(saved) : [];
        const existingIndex = newCart.findIndex(i => i.productId === product.product_id);
        if (existingIndex > -1) {
            newCart[existingIndex].quantity += 1;
        } else {
            newCart.push({
                productId: product.product_id, productName: product.product_name, price: parseFloat(product.price), quantity: 1, productImage: product.product_image, vendorId: product.vendor_id
            });
        }
        await AsyncStorage.setItem('bilibili_cart', JSON.stringify(newCart));
        setCartCount(prev => prev + 1);
        Alert.alert("Success", "Added to Cart!");
        setProductModalVisible(false);
    };

    const filterByVendor = (vendorName) => {
        setShopsModalVisible(false);
        setSearchText(vendorName); 
    };

    const handleLogout = () => {
        Alert.alert("Logout", "Are you sure?", [{ text: "Cancel" }, { text: "Logout", onPress: () => { setProfileModalVisible(false); navigation.replace('Login'); }}]);
    };

    const pickProfileImage = async () => { if (!isEditing) return; let result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ImagePicker.MediaTypeOptions.Images, allowsEditing: true, aspect: [1, 1], quality: 0.5 }); if (!result.canceled) setEditImage(result.assets[0].uri); };
    const saveProfile = async () => { 
        const formData = new FormData(); formData.append('first_name', editFirstName); formData.append('last_name', editLastName); formData.append('phone', editPhone); formData.append('address', editAddress); if (editPassword) formData.append('new_password', editPassword); if (editImage && !editImage.includes('http')) { let filename = editImage.split('/').pop(); let match = /\.(\w+)$/.exec(filename); let type = match ? `image/${match[1]}` : `image`; formData.append('profile_image', { uri: editImage, name: filename, type }); } 
        try { const res = await api.post('/update_profile.php', formData); if (res.data.success) { Alert.alert("Success", "Profile Updated!"); fetchUser(); setIsEditing(false); } else { Alert.alert("Error", res.data.message); } } catch (e) { Alert.alert("Error", "Network Error"); } 
    };
    const handleRateOrder = (order) => { setRatingOrder(order); setHistoryModalVisible(false); setRatingModalVisible(true); };
    const submitRating = () => { Alert.alert("Submitted", "Thank you for your feedback!"); setRatingModalVisible(false); };

    const renderProduct = ({ item }) => (
        <TouchableOpacity style={styles.productCard} onPress={() => { setSelectedProduct(item); setProductModalVisible(true); }}>
            <Image source={{ uri: item.product_image ? `${IMG_URL}/${item.product_image}` : 'https://via.placeholder.com/150' }} style={styles.productImage} resizeMode="contain" />
            <View style={styles.productInfo}><Text style={styles.productName} numberOfLines={2}>{item.product_name}</Text><Text style={styles.vendorName}>{item.vendor_name}</Text><Text style={styles.productPrice}>₱{parseFloat(item.price).toFixed(2)}</Text></View>
            <TouchableOpacity style={styles.addBtn} onPress={() => addToCart(item)}><Text style={styles.addBtnText}>ADD</Text></TouchableOpacity>
        </TouchableOpacity>
    );

    const renderShop = ({ item }) => (
        <TouchableOpacity style={styles.shopGridItem} onPress={() => filterByVendor(item.name)}>
            <View style={styles.shopIconContainer}><Ionicons name="storefront" size={30} color="#385E1E" /></View>
            <Text style={styles.shopGridName} numberOfLines={1}>{item.name}</Text>
            <Text style={styles.shopGridSection}>{item.section || 'General'}</Text>
        </TouchableOpacity>
    );

    const renderOrderHistoryItem = ({ item }) => (
        <View style={styles.historyCard}>
            <View style={styles.rowBetween}><Text style={styles.orderId}>Order #{item.id}</Text><Text style={styles.statusBadge}>{item.status.toUpperCase()}</Text></View>
            <Text style={{color:'#666', fontSize:12, marginBottom:5}}>{item.date}</Text>
            <View style={styles.divider}/>
            {item.items.map((i, idx) => (<Text key={idx} style={styles.orderItem}>• {i.quantity}x {i.product_name}</Text>))}
            <View style={[styles.rowBetween, {marginTop:10}]}>
                <Text style={{fontWeight:'bold'}}>Total: ₱{parseFloat(item.total).toFixed(2)}</Text>
                {item.status === 'completed' && <TouchableOpacity onPress={() => handleRateOrder(item)}><Text style={styles.linkText}>Rate Order</Text></TouchableOpacity>}
            </View>
        </View>
    );

    const renderHeader = () => (
        <View>
            <View style={styles.header}>
                <View style={styles.headerRow}>
                    <Image source={{ uri: `${IMG_URL}/pics/headerlogo.png` }} style={{ height: 60, width: 200, resizeMode: 'contain' }} />
                    <View style={{flex:1}}/>
                    <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.navigate('CartScreen')}>
                        <Ionicons name="cart-outline" size={24} color="#FFF" />
                        {cartCount > 0 && <View style={styles.badge}><Text style={styles.badgeText}>{cartCount}</Text></View>}
                    </TouchableOpacity>
                    <TouchableOpacity style={{marginLeft: 10}} onPress={() => setProfileModalVisible(true)}>
                        {user && user.profile_image ? <Image source={{ uri: `${IMG_URL}/${user.profile_image}` }} style={styles.avatar} /> : <View style={[styles.avatar, {backgroundColor:'#EEE', justifyContent:'center', alignItems:'center'}]}><Text style={{color: '#76944C', fontWeight:'bold'}}>{user?.first_name?.charAt(0) || '?'}</Text></View>}
                    </TouchableOpacity>
                </View>
                <View style={styles.searchContainer}>
                    <Ionicons name="search" size={20} color="#666" style={{marginRight: 8}} />
                    <TextInput style={styles.searchInput} placeholder="Search products..." value={searchText} onChangeText={setSearchText} />
                </View>
            </View>
            <FlatList horizontal data={categories} showsHorizontalScrollIndicator={false} keyExtractor={item => item} contentContainerStyle={styles.categoryList} renderItem={({ item }) => (
                <TouchableOpacity style={[styles.categoryPill, selectedCategory === item && styles.categoryPillActive]} onPress={() => handleCategorySelect(item)}>
                    <Text style={[styles.categoryText, selectedCategory === item && styles.categoryTextActive]}>{item}</Text>
                </TouchableOpacity>
            )} />
            <View style={styles.promoContainer}>
                <View style={styles.promoBanner}>
                    <View><Text style={styles.promoBadge}>SUPER SULIT</Text><Text style={styles.promoTitle}>FREE DELIVERY!</Text><Text style={styles.promoSub}>For orders ₱500 & up</Text></View>
                    <Ionicons name="bicycle" size={70} color="#385E1E" style={{opacity: 0.2}} />
                </View>
                <View style={styles.sideCardsRow}>
                    <View style={styles.sideCard}><Text style={styles.sideCardTitle}>Shop. Save.</Text><Text style={styles.sideCardSub}>Fresh & Fast</Text></View>
                    <TouchableOpacity style={[styles.sideCard, {backgroundColor: '#FFF9C4'}]} onPress={() => setShopsModalVisible(true)}>
                        <Text style={styles.sideCardTitle}>Support Local</Text><Text style={styles.sideCardSub}>View Shops</Text><Ionicons name="storefront" size={24} color="#FBC02D" style={{position:'absolute', bottom:15, right:15}} />
                    </TouchableOpacity>
                </View>
            </View>
            <Text style={styles.sectionTitle}>{selectedCategory === 'All' ? 'All Products' : selectedCategory}</Text>
        </View>
    );

    return (
        <ImageBackground source={{ uri: `${IMG_URL}/pics/bg.png` }} style={styles.container} resizeMode="cover">
            <StatusBar backgroundColor="#76944C" barStyle="light-content" />
            {loading ? <ActivityIndicator size="large" color="#76944C" style={{marginTop: 50}} /> : (
                <FlatList
                    data={filteredProducts}
                    keyExtractor={item => item.product_id.toString()}
                    renderItem={renderProduct}
                    numColumns={2}
                    ListHeaderComponent={renderHeader}
                    contentContainerStyle={{ paddingBottom: 20 }}
                    columnWrapperStyle={{ justifyContent: 'space-between', paddingHorizontal: 15 }}
                    refreshControl={ <RefreshControl refreshing={refreshing} onRefresh={onRefresh} colors={["#76944C"]} /> }
                    initialNumToRender={6}
                    maxToRenderPerBatch={6}
                    windowSize={5}
                    removeClippedSubviews={true}
                />
            )}

            {/* PRODUCT DETAILS MODAL */}
            <Modal animationType="slide" transparent={true} visible={productModalVisible} onRequestClose={() => setProductModalVisible(false)}>
                <View style={styles.modalOverlay}><View style={styles.modalContent}>
                    <ScrollView>
                        {selectedProduct && (<>
                            <Image source={{ uri: selectedProduct.product_image ? `${IMG_URL}/${selectedProduct.product_image}` : 'https://via.placeholder.com/150' }} style={styles.modalImage} resizeMode="contain" />
                            <Text style={styles.modalTitle}>{selectedProduct.product_name}</Text><Text style={styles.modalVendor}>Sold by: {selectedProduct.vendor_name}</Text><Text style={styles.modalPrice}>₱{parseFloat(selectedProduct.price).toFixed(2)}</Text><Text style={styles.modalLabel}>Description:</Text><Text style={styles.modalDesc}>{selectedProduct.description}</Text><Text style={styles.modalLabel}>Stock:</Text><Text style={styles.modalDesc}>{selectedProduct.current_stock} items available</Text>
                        </>)}
                    </ScrollView>
                    <View style={styles.modalButtons}>
                        <TouchableOpacity style={[styles.modalCloseBtn, {flex: 1}]} onPress={() => setProductModalVisible(false)}><Text style={styles.btnTextDark}>Close</Text></TouchableOpacity>
                        <TouchableOpacity style={[styles.modalAddBtn, {flex: 1}]} onPress={() => addToCart(selectedProduct)}><Text style={styles.btnTextWhite}>Add to Cart</Text></TouchableOpacity>
                    </View>
                </View></View>
            </Modal>

            {/* PROFILE MODAL */}
            <Modal animationType="fade" transparent={true} visible={profileModalVisible} onRequestClose={() => setProfileModalVisible(false)}>
                <View style={styles.modalOverlay}>
                    <View style={styles.profileCardNew}>
                        <View style={styles.profileHeaderBg} />
                        <TouchableOpacity onPress={pickProfileImage} disabled={!isEditing} style={styles.profileAvatarContainer}>
                            <Image source={{ uri: editImage ? editImage : (user?.profile_image ? `${IMG_URL}/${user.profile_image}` : 'https://via.placeholder.com/100') }} style={styles.profileAvatarNew} />
                            {isEditing && <View style={styles.editBadge}><Ionicons name="camera" size={12} color="#FFF" /></View>}
                        </TouchableOpacity>
                        <View style={styles.profileBody}>
                            <View style={styles.profileRowBetween}><Text style={styles.profileTitleNew}>My Profile</Text><TouchableOpacity onPress={() => setIsEditing(!isEditing)}><Text style={{color:'#76944C', fontWeight:'bold'}}>{isEditing ? 'Cancel' : 'Edit'}</Text></TouchableOpacity></View>
                            {isEditing ? (
                                <ScrollView style={{maxHeight: 300}}>
                                    <Text style={styles.inputLabel}>First Name</Text><TextInput style={styles.inputNew} value={editFirstName} onChangeText={setEditFirstName} />
                                    <Text style={styles.inputLabel}>Last Name</Text><TextInput style={styles.inputNew} value={editLastName} onChangeText={setEditLastName} />
                                    <Text style={styles.inputLabel}>Phone</Text><TextInput style={styles.inputNew} value={editPhone} onChangeText={setEditPhone} keyboardType="phone-pad" />
                                    <Text style={styles.inputLabel}>Address</Text><TextInput style={styles.inputNew} value={editAddress} onChangeText={setEditAddress} />
                                    <TouchableOpacity style={styles.saveBtnNew} onPress={saveProfile}><Text style={styles.btnTextWhite}>Save Changes</Text></TouchableOpacity>
                                </ScrollView>
                            ) : (
                                <View style={{alignItems:'center', width:'100%'}}>
                                    <Text style={styles.profileNameNew}>{user?.first_name} {user?.last_name}</Text>
                                    <Text style={styles.profileEmailNew}>{user?.email}</Text>
                                    <View style={styles.menuContainer}>
                                        <TouchableOpacity style={styles.menuItem} onPress={() => { setProfileModalVisible(false); fetchOrderHistory(); setHistoryModalVisible(true); }}>
                                            <View style={styles.menuIconBox}><Ionicons name="receipt" size={20} color="#FFF" /></View><Text style={styles.menuItemText}>Order History</Text><Ionicons name="chevron-forward" size={20} color="#ccc" />
                                        </TouchableOpacity>
                                        <TouchableOpacity style={styles.menuItem} onPress={() => { setProfileModalVisible(false); setHelpModalVisible(true); }}>
                                            <View style={[styles.menuIconBox, {backgroundColor:'#FFC107'}]}><Ionicons name="help-buoy" size={20} color="#FFF" /></View><Text style={styles.menuItemText}>Help Center</Text><Ionicons name="chevron-forward" size={20} color="#ccc" />
                                        </TouchableOpacity>
                                    </View>
                                </View>
                            )}
                            {!isEditing && <TouchableOpacity style={styles.logoutBtn} onPress={handleLogout}><Text style={styles.logoutText}>LOGOUT</Text></TouchableOpacity>}
                            <TouchableOpacity style={styles.closeBtnSimple} onPress={() => setProfileModalVisible(false)}><Text style={styles.btnTextDark}>Close</Text></TouchableOpacity>
                        </View>
                    </View>
                </View>
            </Modal>

            {/* HELP CENTER MODAL */}
            <Modal animationType="slide" transparent={true} visible={helpModalVisible} onRequestClose={() => setHelpModalVisible(false)}>
                <View style={styles.modalOverlay}><View style={styles.modalContent}>
                    <Text style={styles.modalTitle}>Help Center</Text>
                    <ScrollView style={{marginVertical:10}}>
                        <View style={styles.faqItem}><Text style={styles.faqQ}>Q: How do I track my order?</Text><Text style={styles.faqA}>A: Go to Order History. Status updates from 'Pending' to 'Processing' to 'Completed'.</Text></View>
                        <View style={styles.faqItem}><Text style={styles.faqQ}>Q: Can I cancel my order?</Text><Text style={styles.faqA}>A: Only if the status is still 'Pending'. Once processing, you cannot cancel.</Text></View>
                        <View style={styles.contactBox}><Ionicons name="call" size={24} color="#76944C" /><Text style={{fontWeight:'bold', marginTop:5}}>Hotline: 0912-345-6789</Text><Text>Email: support@bilibili.com</Text></View>
                    </ScrollView>
                    <TouchableOpacity style={[styles.modalCloseBtn, {marginTop: 20, width: '100%', flex: 0}]} onPress={() => setHelpModalVisible(false)}><Text style={styles.btnTextDark}>Close</Text></TouchableOpacity>
                </View></View>
            </Modal>

            {/* SHOPS MODAL */}
            <Modal animationType="slide" transparent={true} visible={shopsModalVisible} onRequestClose={() => setShopsModalVisible(false)}>
                <View style={styles.modalOverlay}>
                    <View style={[styles.modalContent, {height:'80%'}]}>
                        <Text style={styles.modalTitle}>Support Local Shops</Text>
                        <View style={{flex: 1}}>
                            <FlatList 
                                data={shops} 
                                keyExtractor={item => item.id.toString()} 
                                numColumns={2} 
                                columnWrapperStyle={{justifyContent:'space-between'}} 
                                renderItem={renderShop} 
                            />
                        </View>
                        <TouchableOpacity style={[styles.modalCloseBtn, {marginTop:10, width: '100%', flex: 0}]} onPress={() => setShopsModalVisible(false)}><Text style={styles.btnTextDark}>Close</Text></TouchableOpacity>
                    </View>
                </View>
            </Modal>

            {/* ORDER HISTORY MODAL */}
            <Modal animationType="slide" transparent={true} visible={historyModalVisible} onRequestClose={() => setHistoryModalVisible(false)}>
                <View style={styles.modalOverlay}>
                    <View style={[styles.modalContent, {height:'80%'}]}>
                        <Text style={styles.modalTitle}>Order History</Text>
                        <View style={{flex: 1}}>
                            <FlatList 
                                data={orderHistory} 
                                renderItem={renderOrderHistoryItem} 
                                keyExtractor={item => item.id.toString()} 
                                ListEmptyComponent={<Text style={{textAlign:'center', marginTop:50, color:'#999'}}>No orders yet.</Text>} 
                            />
                        </View>
                        <TouchableOpacity style={[styles.modalCloseBtn, { marginTop: 10, width: '100%', flex: 0 }]} onPress={() => setHistoryModalVisible(false)}><Text style={styles.btnTextDark}>Close</Text></TouchableOpacity>
                    </View>
                </View>
            </Modal>

            {/* RATINGS MODAL */}
            <Modal visible={ratingModalVisible} transparent animationType="slide">
                <View style={styles.modalOverlay}>
                    <View style={styles.modalContent}>
                        <Text style={styles.modalTitle}>Rate Order</Text>
                        <View style={{flexDirection:'row', justifyContent:'center', marginVertical:20}}>
                            {[1,2,3,4,5].map(s=><TouchableOpacity key={s} onPress={()=>setStars(s)}><Ionicons name={s<=stars?"star":"star-outline"} size={40} color="#FFC107" style={{marginHorizontal:5}}/></TouchableOpacity>)}
                        </View>
                        <View style={styles.modalButtons}>
                            <TouchableOpacity style={[styles.modalCloseBtn, {flex: 1}]} onPress={()=>setRatingModalVisible(false)}><Text style={styles.btnTextDark}>Cancel</Text></TouchableOpacity>
                            <TouchableOpacity style={[styles.modalAddBtn, {flex: 1}]} onPress={submitRating}><Text style={styles.btnTextWhite}>Submit</Text></TouchableOpacity>
                        </View>
                    </View>
                </View>
            </Modal>

        </ImageBackground>
    );
};

const styles = StyleSheet.create({
    container: { flex: 1 }, 
    header: { backgroundColor: '#FFC107', padding: 15, paddingTop: 40, borderBottomLeftRadius: 20, borderBottomRightRadius: 20 },
    headerRow: { flexDirection: 'row', alignItems: 'center', marginBottom: 15 },
    iconBtn: { marginRight: 10, padding: 5 },
    avatar: { width: 35, height: 35, borderRadius: 17.5, borderWidth: 2, borderColor: '#FFF' },
    badge: { position: 'absolute', top: -5, right: -5, backgroundColor: 'red', borderRadius: 10, width: 18, height: 18, justifyContent: 'center', alignItems: 'center' },
    badgeText: { color: 'white', fontSize: 10, fontWeight: 'bold' },
    searchContainer: { flexDirection: 'row', backgroundColor: '#FFF', borderRadius: 25, padding: 10, alignItems: 'center' },
    searchInput: { flex: 1, fontSize: 16 },
    categoryList: { paddingVertical: 15, paddingHorizontal: 10 },
    categoryPill: { backgroundColor: '#FFF', paddingHorizontal: 15, paddingVertical: 8, borderRadius: 20, marginRight: 8, elevation: 1 },
    categoryPillActive: { backgroundColor: '#43A047' },
    categoryText: { color: '#333', fontSize: 12, fontWeight: '600' },
    categoryTextActive: { color: '#FFF' },
    promoContainer: { paddingHorizontal: 15, marginBottom: 15 },
    promoBanner: { backgroundColor: '#C8E6C9', borderRadius: 15, padding: 20, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', elevation: 2, marginBottom: 10 },
    promoBadge: { backgroundColor: '#FFC107', alignSelf: 'flex-start', paddingHorizontal: 8, paddingVertical: 2, borderRadius: 10, fontSize: 10, fontWeight: 'bold', marginBottom: 5 },
    promoTitle: { fontSize: 22, fontWeight: '800', color: '#1B5E20' },
    promoSub: { color: '#333', fontSize: 12 },
    sideCardsRow: { flexDirection: 'row', gap: 10 },
    sideCard: { flex: 1, backgroundColor: '#FFF', padding: 15, borderRadius: 15, elevation: 4, height: 100, justifyContent: 'center' },
    sideCardTitle: { fontSize: 16, fontWeight: 'bold', color: '#333' },
    sideCardSub: { fontSize: 12, color: '#666' },
    sectionTitle: { fontSize: 18, fontWeight: 'bold', marginHorizontal: 15, marginBottom: 10, color: '#333' },
    productCard: { backgroundColor: '#FFF', width: '48%', borderRadius: 15, marginBottom: 15, padding: 10, elevation: 2 },
    productImage: { width: '100%', height: 120, borderRadius: 10, marginBottom: 10 },
    productInfo: { flex: 1 },
    productName: { fontSize: 13, fontWeight: '600', color: '#333', marginBottom: 2, height: 35 },
    vendorName: { fontSize: 10, color: '#888', marginBottom: 5 },
    productPrice: { fontSize: 15, fontWeight: 'bold', color: '#43A047', marginBottom: 8 },
    addBtn: { backgroundColor: '#43A047', paddingVertical: 6, borderRadius: 15, width: '100%', alignItems: 'center' },
    addBtnText: { color: '#FFF', fontWeight: 'bold', fontSize: 12 },
    
    // TEXT STYLES (Fixes invisible buttons)
    btnTextWhite: { color: '#FFFFFF', fontWeight: 'bold', fontSize: 14, textAlign: 'center' },
    btnTextDark: { color: '#333333', fontWeight: 'bold', fontSize: 14, textAlign: 'center' },
    linkText: { color: '#2196F3', fontWeight: 'bold', marginTop: 5 },

    // Modal Styles
    modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', justifyContent: 'center', alignItems: 'center', padding: 20 },
    modalContent: { backgroundColor: '#FFF', width: '100%', borderRadius: 20, padding: 20, maxHeight: '80%' },
    modalImage: { width: '100%', height: 200, marginBottom: 15, borderRadius: 10 },
    modalTitle: { fontSize: 22, fontWeight: 'bold', color: '#333', marginBottom: 5 },
    modalVendor: { fontSize: 14, color: '#666', marginBottom: 10, fontStyle: 'italic' },
    modalPrice: { fontSize: 24, fontWeight: 'bold', color: '#43A047', marginBottom: 15 },
    modalLabel: { fontSize: 16, fontWeight: 'bold', marginTop: 10 },
    modalDesc: { fontSize: 14, color: '#555', lineHeight: 20 },
    modalButtons: { flexDirection: 'row', marginTop: 20, gap: 10 },
    
    // UPDATED: Standard Close/Action Buttons
    modalCloseBtn: { padding: 12, backgroundColor: '#E0E0E0', borderRadius: 10, alignItems: 'center', justifyContent: 'center' },
    modalAddBtn: { padding: 12, backgroundColor: '#43A047', borderRadius: 10, alignItems: 'center', justifyContent: 'center' },

    // New Profile Styles
    profileCardNew: { backgroundColor: '#FFF', width: '90%', borderRadius: 20, overflow: 'hidden', alignItems: 'center', maxHeight:'85%' },
    profileHeaderBg: { width: '100%', height: 80, backgroundColor: '#FFD21F' },
    profileAvatarContainer: { marginTop: -40, marginBottom: 10 },
    profileAvatarNew: { width: 90, height: 90, borderRadius: 45, borderWidth: 4, borderColor: '#FFF' },
    editBadge: { position:'absolute', bottom:0, right:0, backgroundColor:'#4CAF50', padding:5, borderRadius:10 },
    profileBody: { width:'100%', padding: 20, paddingTop: 0 },
    profileRowBetween: { flexDirection:'row', justifyContent:'space-between', alignItems:'center', marginBottom: 10 },
    profileTitleNew: { fontSize: 20, fontWeight: 'bold', color: '#385E1E' },
    profileNameNew: { fontSize: 22, fontWeight: 'bold', color: '#333', textAlign:'center' },
    profileEmailNew: { color: '#666', textAlign:'center', marginBottom: 20 },
    menuContainer: { gap: 10, width: '100%' },
    menuItem: { flexDirection:'row', alignItems:'center', backgroundColor:'#F5F5F5', padding: 15, borderRadius: 12 },
    menuIconBox: { width: 35, height: 35, borderRadius: 10, backgroundColor: '#76944C', justifyContent:'center', alignItems:'center', marginRight: 15 },
    menuItemText: { flex: 1, fontSize: 16, fontWeight: '600', color:'#444' },
    logoutBtn: { backgroundColor: '#FF6B6B', padding: 15, borderRadius: 12, alignItems: 'center', marginTop: 20 },
    logoutText: { color: '#FFF', fontWeight: 'bold' },
    closeBtnSimple: { alignSelf:'center', marginTop:15, padding:10 },
    inputNew: { borderBottomWidth: 1, borderBottomColor: '#DDD', paddingVertical: 8, fontSize: 16, color: '#333', marginBottom: 10 },
    inputLabel: { fontSize: 12, color: '#888', marginTop: 10 },
    saveBtnNew: { backgroundColor: '#4CAF50', padding: 15, borderRadius: 12, alignItems: 'center', marginTop: 20 },

    // Shop Grid & History
    shopGridItem: { width: '48%', backgroundColor: '#F9F9F9', borderRadius: 15, padding: 15, marginBottom: 15, alignItems: 'center', elevation: 2 },
    shopIconContainer: { width: 60, height: 60, borderRadius: 30, backgroundColor: '#C8E6C9', justifyContent:'center', alignItems:'center', marginBottom: 10 },
    shopGridName: { fontWeight:'bold', fontSize: 14, textAlign:'center' },
    shopGridSection: { fontSize: 10, color:'#777' },
    faqItem: { backgroundColor: '#FAFAFA', padding: 15, borderRadius: 10, marginBottom: 10, borderLeftWidth: 3, borderLeftColor: '#FFD21F' },
    faqQ: { fontWeight: 'bold', marginBottom: 5 },
    faqA: { color: '#555', fontSize: 13 },
    contactBox: { alignItems:'center', marginTop: 20, padding: 20, backgroundColor: '#F0F4C3', borderRadius: 15 },
    historyCard: { backgroundColor:'#FAFAFA', padding:15, borderRadius:10, marginBottom:10 },
    rowBetween: { flexDirection:'row', justifyContent:'space-between' },
    orderId: { fontWeight:'bold' },
    statusBadge: { fontSize:12, color:'#76944C' },
    orderItem: { fontSize: 14, color: '#444' },
    divider: { height: 1, backgroundColor: '#DDD', marginVertical: 10 }
});

export default CustomerDashboard;