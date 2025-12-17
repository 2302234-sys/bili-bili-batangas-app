import React, { useState } from 'react';
import { View, Text, TextInput, TouchableOpacity, StyleSheet, ScrollView, Alert, Image, Modal, ImageBackground } from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import api, { IMG_URL } from '../services/api';

const VendorRegistrationScreen = ({ navigation }) => {
    const [stallName, setStallName] = useState('');
    const [permitNo, setPermitNo] = useState('');
    const [marketSection, setMarketSection] = useState('');
    const [additionalInfo, setAdditionalInfo] = useState('');
    const [permitImage, setPermitImage] = useState(null);
    const [loading, setLoading] = useState(false);
    const [modalVisible, setModalVisible] = useState(false);

    const sections = ["Meat Section", "Vegetable Section", "Fruit Section", "Fish Section", "Dry Goods", "Home Essentials"];

    const pickImage = async () => {
        let result = await ImagePicker.launchImageLibraryAsync({
            mediaTypes: ImagePicker.MediaTypeOptions.Images,
            allowsEditing: true,
            aspect: [3, 4],
            quality: 0.5,
        });

        if (!result.canceled) {
            setPermitImage(result.assets[0].uri);
        }
    };

    const handleSubmit = async () => {
        if (!stallName || !permitNo || !marketSection || !permitImage) {
            return Alert.alert("Missing Fields", "Please fill all required fields and upload your permit.");
        }

        setLoading(true);
        const formData = new FormData();
        formData.append('stallName', stallName);
        formData.append('permitNo', permitNo);
        formData.append('marketSection', marketSection);
        formData.append('additionalInfo', additionalInfo);

        let filename = permitImage.split('/').pop();
        let match = /\.(\w+)$/.exec(filename);
        let type = match ? `image/${match[1]}` : `image`;
        formData.append('permitFile', { uri: permitImage, name: filename, type });

        try {
            const res = await api.post('/vendor_complete_registration.php', formData);
            if (res.data.success) {
                Alert.alert("Success!", "Application submitted. Please wait for admin approval.");
                navigation.replace('PendingScreen');
            } else {
                Alert.alert("Error", res.data.message || "Registration failed.");
            }
        } catch (error) {
            console.log(error);
            Alert.alert("Error", "Network error occurred.");
        } finally {
            setLoading(false);
        }
    };

    return (
        <ImageBackground source={{ uri: `${IMG_URL}/pics/bg.png` }} style={styles.background} resizeMode="cover">
            <ScrollView contentContainerStyle={styles.centerContainer} showsVerticalScrollIndicator={false}>
                <View style={styles.card}>
                    <View style={styles.iconHeader}>
                        <Ionicons name="storefront" size={50} color="#76944C" />
                    </View>
                    <Text style={styles.header}>Step 2: Business Details</Text>
                    <Text style={styles.subHeader}>Please complete your vendor profile.</Text>

                    <Text style={styles.label}>Stall / Shop Name *</Text>
                    <TextInput style={styles.input} value={stallName} onChangeText={setStallName} placeholder="e.g. Mang Juan's Meat Shop" />

                    <Text style={styles.label}>Market Section *</Text>
                    <TouchableOpacity style={styles.pickerBtn} onPress={() => setModalVisible(true)}>
                        <Text style={[styles.pickerText, !marketSection && {color: '#999'}]}>
                            {marketSection || "Select Section"}
                        </Text>
                        <Ionicons name="chevron-down" size={20} color="#666" />
                    </TouchableOpacity>

                    <Text style={styles.label}>Business Permit No. *</Text>
                    <TextInput style={styles.input} value={permitNo} onChangeText={setPermitNo} placeholder="Permit Number" />

                    <Text style={styles.label}>Upload Business Permit *</Text>
                    <TouchableOpacity style={styles.uploadBtn} onPress={pickImage}>
                        {permitImage ? (
                            <Image source={{ uri: permitImage }} style={styles.previewImage} />
                        ) : (
                            <View style={{ alignItems: 'center' }}>
                                <Ionicons name="cloud-upload-outline" size={40} color="#76944C" />
                                <Text style={{ color: '#76944C', marginTop: 5 }}>Tap to Upload Image</Text>
                            </View>
                        )}
                    </TouchableOpacity>

                    <Text style={styles.label}>Additional Info (Optional)</Text>
                    <TextInput style={[styles.input, { height: 80, textAlignVertical: 'top' }]} value={additionalInfo} onChangeText={setAdditionalInfo} multiline placeholder="Describe your shop..." />

                    <TouchableOpacity style={styles.submitBtn} onPress={handleSubmit} disabled={loading}>
                        <Text style={styles.submitText}>{loading ? "Submitting..." : "Submit for Approval"}</Text>
                    </TouchableOpacity>
                </View>
            </ScrollView>

            {/* Section Picker Modal */}
            <Modal visible={modalVisible} transparent animationType="slide">
                <View style={styles.modalOverlay}>
                    <View style={styles.modalContent}>
                        <Text style={styles.modalTitle}>Select Market Section</Text>
                        <ScrollView style={{maxHeight: 300}}>
                            {sections.map((sec) => (
                                <TouchableOpacity key={sec} style={styles.modalItem} onPress={() => { setMarketSection(sec); setModalVisible(false); }}>
                                    <Text style={styles.modalItemText}>{sec}</Text>
                                    {marketSection === sec && <Ionicons name="checkmark" size={20} color="#76944C" />}
                                </TouchableOpacity>
                            ))}
                        </ScrollView>
                        <TouchableOpacity style={styles.closeBtn} onPress={() => setModalVisible(false)}>
                            <Text style={styles.closeText}>Cancel</Text>
                        </TouchableOpacity>
                    </View>
                </View>
            </Modal>
        </ImageBackground>
    );
};

const styles = StyleSheet.create({
    background: { flex: 1 },
    // Centering Logic
    centerContainer: { flexGrow: 1, justifyContent: 'center', padding: 20 },
    
    card: { backgroundColor: 'white', padding: 25, borderRadius: 20, elevation: 8, shadowColor: "#000", shadowOffset: { width: 0, height: 2 }, shadowOpacity: 0.2, shadowRadius: 4 },
    
    iconHeader: { alignSelf: 'center', marginBottom: 10, backgroundColor: '#F1F8E9', padding: 15, borderRadius: 50 },
    header: { fontSize: 22, fontWeight: 'bold', color: '#385E1E', textAlign: 'center', marginBottom: 5 },
    subHeader: { textAlign: 'center', color: '#666', marginBottom: 25 },
    
    label: { fontWeight: 'bold', marginTop: 15, marginBottom: 8, color: '#333', fontSize: 14 },
    input: { borderWidth: 1, borderColor: '#DDD', padding: 14, borderRadius: 12, backgroundColor: '#FAFAFA', fontSize: 16 },
    
    pickerBtn: { borderWidth: 1, borderColor: '#DDD', padding: 14, borderRadius: 12, backgroundColor: '#FAFAFA', flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
    pickerText: { color: '#333', fontSize: 16 },
    
    uploadBtn: { height: 160, borderWidth: 2, borderColor: '#76944C', borderStyle: 'dashed', borderRadius: 15, justifyContent: 'center', alignItems: 'center', backgroundColor: '#F9FBE7', marginTop: 5 },
    previewImage: { width: '100%', height: '100%', borderRadius: 12, resizeMode: 'contain' },
    
    submitBtn: { backgroundColor: '#76944C', padding: 16, borderRadius: 12, alignItems: 'center', marginTop: 30, shadowColor: "#76944C", shadowOffset: {width:0, height:4}, shadowOpacity:0.3, shadowRadius:5, elevation:5 },
    submitText: { color: 'white', fontWeight: 'bold', fontSize: 18, letterSpacing: 1 },
    
    // Modal
    modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', justifyContent: 'center', padding: 30 },
    modalContent: { backgroundColor: 'white', borderRadius: 20, padding: 20, elevation: 5 },
    modalTitle: { fontSize: 20, fontWeight: 'bold', marginBottom: 20, textAlign: 'center', color: '#333' },
    modalItem: { paddingVertical: 15, borderBottomWidth: 1, borderBottomColor: '#F0F0F0', flexDirection: 'row', justifyContent: 'space-between' },
    modalItemText: { fontSize: 16, color: '#444' },
    closeBtn: { marginTop: 20, alignItems: 'center', padding: 12, backgroundColor: '#F5F5F5', borderRadius: 10 },
    closeText: { color: '#FF5252', fontWeight: 'bold', fontSize: 16 }
});

export default VendorRegistrationScreen;