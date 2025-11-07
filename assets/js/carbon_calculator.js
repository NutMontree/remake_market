// ไฟล์: assets/js/carbon_calculator.js

// 💡 ตารางค่า Emission Factor โดยประมาณ (kgCO2e ต่อ kg ของวัสดุที่ถูกทดแทน)
const EMISSION_FACTORS = {
    'plastic_pet': 3.0,
    'rubber_tire': 2.0,
    'fabric_cotton': 5.5,
    'paper_carton': 1.0,
    'metal_aluminum': 10.0,
    'glass': 0.3,
    'other': 1.5
};

/**
 * คำนวณ Carbon Credit สุทธิ โดยอิงจาก Input ในฟอร์ม
 */
function calculateCarbonFootprint() {
    // ดึง Element
    const materialSelect = document.getElementById('material_factor');
    const weightInput = document.getElementById('material_weight');
    const actualEmissionInput = document.getElementById('actual_emission');
    const cfpOutput = document.getElementById('carbon_footprint');
    const avoidedDisplay = document.getElementById('avoided_emission_display');

    // ดึงและแปลงค่าเป็นตัวเลข (กำหนดเป็น 0 หากแปลงไม่ได้)
    const factorKey = materialSelect.value;
    const weight = parseFloat(weightInput.value) || 0;
    const actualEmission = parseFloat(actualEmissionInput.value) || 0;

    // เลือก Emission Factor
    const emissionFactor = EMISSION_FACTORS[factorKey] || EMISSION_FACTORS['other'];

    // 1. คาร์บอนที่หลีกเลี่ยงได้ (Avoided Emission)
    const avoidedEmission = weight * emissionFactor;

    // 2. Carbon Credit สุทธิ (Net Carbon Credit)
    const netCarbonCredit = avoidedEmission - actualEmission;

    // อัปเดตฟิลด์หลักและแสดงผล
    cfpOutput.value = netCarbonCredit.toFixed(2);
    avoidedDisplay.textContent =
        `คาร์บอนที่หลีกเลี่ยงได้โดยประมาณ: ${avoidedEmission.toFixed(2)} kgCO2e`;
}

// 📌 Event Listener: เมื่อ DOM โหลดเสร็จ ให้ผูกฟังก์ชันคำนวณกับการเปลี่ยนแปลงของ Input
document.addEventListener('DOMContentLoaded', () => {
    // ผูกฟังก์ชันเมื่อค่าใน Input/Select มีการเปลี่ยนแปลง
    document.getElementById('material_factor').addEventListener('input', calculateCarbonFootprint);
    document.getElementById('material_weight').addEventListener('input', calculateCarbonFootprint);
    document.getElementById('actual_emission').addEventListener('input', calculateCarbonFootprint);

    // เรียกคำนวณครั้งแรกเมื่อโหลดหน้า
    calculateCarbonFootprint();
});